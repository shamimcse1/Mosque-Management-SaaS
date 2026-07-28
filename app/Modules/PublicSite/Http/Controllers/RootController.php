<?php

namespace App\Modules\PublicSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Entitlement\Services\Entitlements;
use App\Modules\Tenancy\Support\TenantContext;
use App\Modules\Tenancy\Support\TenantResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Permission\PermissionRegistrar;

/**
 * Handles "/" for every host without the tenant middleware (which would 404 on
 * the central domain):
 *   - central domain      → marketing welcome page
 *   - tenant + website on → the mosque's public home
 *   - tenant + website off → the login page
 *   - unknown host        → marketing welcome
 */
class RootController extends Controller
{
    public function __construct(
        protected TenantResolver $resolver,
        protected TenantContext $context,
        protected Entitlements $entitlements,
    ) {}

    public function index(Request $request, PublicSiteController $site)
    {
        $host = $request->getHost();

        if ($this->resolver->isCentral($host)) {
            return view('welcome');
        }

        $tenant = $this->resolver->resolve($host);
        if (! $tenant) {
            return view('welcome');
        }

        $this->context->set($tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());

        if ($this->entitlements->can('website.public')) {
            return $site->home();
        }

        return redirect('/login');
    }

    /** Host-aware robots.txt. */
    public function robots(Request $request): Response
    {
        $host = $request->getHost();
        $lines = ['User-agent: *'];

        if ($this->isPublicMosque($host)) {
            $lines[] = 'Allow: /';
            $lines[] = 'Disallow: /login';
            $lines[] = '';
            $lines[] = 'Sitemap: '.$request->getSchemeAndHttpHost().'/sitemap.xml';
        } elseif ($this->resolver->isCentral($host)) {
            $lines[] = 'Allow: /';
            $lines[] = 'Disallow: /admin';
        } else {
            // Tenant without a public site (or unknown host): keep it out of search.
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Per-mosque sitemap.xml of the enabled public pages. */
    public function sitemap(Request $request): Response
    {
        abort_unless($this->isPublicMosque($request->getHost()), 404);

        $tenant = $this->context->get();
        $base = $request->getSchemeAndHttpHost();

        $paths = ['/', '/prayer-times'];
        $sectionPaths = [
            'guide'         => '/prayer-guide',   'janazah_guide' => '/funeral-guide',
            'events'        => '/whats-on',       'news'          => '/notices',
            'janazah'       => '/janazah-notices','team'          => '/team',
            'classes'       => '/madrasah',       'zakat'         => '/zakat',
            'contact'       => '/contact',        'nikah_request' => '/nikah-request',
            'volunteer'     => '/volunteer',      'campaigns'     => '/fundraising',
            'qibla'         => '/qibla',          'calendar'      => '/calendar',
            'livestream'    => '/live',           'donate'        => '/donate',
        ];
        foreach ($sectionPaths as $section => $path) {
            if ($tenant->showsSection($section)) {
                $paths[] = $path;
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($paths as $path) {
            $xml .= '  <url><loc>'.htmlspecialchars($base.$path, ENT_XML1).'</loc></url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Resolve the host and set tenant context; true only for a live public mosque site. */
    protected function isPublicMosque(string $host): bool
    {
        if ($this->resolver->isCentral($host)) {
            return false;
        }

        $tenant = $this->resolver->resolve($host);
        if (! $tenant) {
            return false;
        }

        $this->context->set($tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());

        return $this->entitlements->can('website.public');
    }
}
