<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated user actually belongs to the workspace being
 * accessed. Because the session cookie is shared across subdomains
 * (SESSION_DOMAIN), a user logged into one mosque could otherwise reach another
 * mosque's authenticated app by changing the subdomain. Platform admins are
 * exempt (support/impersonation). Applies only to the authenticated tenant app,
 * never the public site.
 */
class EnsureTenantMember
{
    public function __construct(protected TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tenant = $this->context->get();

        if ($user && $tenant && ! $user->isPlatformAdmin()
            && (int) $user->tenant_id !== (int) $tenant->getKey()) {
            abort(403, 'You do not have access to this workspace.');
        }

        return $next($request);
    }
}
