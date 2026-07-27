<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\TenantContext;
use App\Modules\Tenancy\Support\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active tenant from the request hostname and binds it into
 * the TenantContext. Apply to the tenant-facing route group.
 *
 * Resolution order:
 *   1. Exact hostname match in the domains table (handles custom domains
 *      and explicit subdomain rows).
 *   2. Fallback: first label of the host treated as a tenant slug
 *      (peace.mosqueapp.com -> slug "peace").
 *
 * Also primes spatie/laravel-permission's team id so all role/permission
 * checks are automatically scoped to this tenant.
 */
class ResolveTenant
{
    public function __construct(
        protected TenantContext $context,
        protected TenantResolver $resolver,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolver->resolve($request->getHost());

        abort_if($tenant === null, 404, 'Unknown mosque workspace.');
        abort_if($tenant->status === Tenant::STATUS_SUSPENDED, 403, 'This workspace is suspended.');

        $this->context->set($tenant);

        // Scope spatie roles/permissions to this tenant (team_id = tenant id).
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($tenant->getKey());
        } else {
            app(\Spatie\Permission\PermissionRegistrar::class)
                ->setPermissionsTeamId($tenant->getKey());
        }

        return $next($request);
    }
}
