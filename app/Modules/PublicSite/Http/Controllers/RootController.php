<?php

namespace App\Modules\PublicSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Entitlement\Services\Entitlements;
use App\Modules\Tenancy\Support\TenantContext;
use App\Modules\Tenancy\Support\TenantResolver;
use Illuminate\Http\Request;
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
}
