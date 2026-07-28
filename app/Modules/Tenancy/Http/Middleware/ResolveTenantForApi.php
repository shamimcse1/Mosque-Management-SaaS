<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\TenantContext;
use App\Modules\Tenancy\Support\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tenant resolution for the JSON API. Mobile clients don't use subdomains, so
 * the active tenant is resolved in this order:
 *
 *   1. The authenticated user's own tenant_id (Sanctum token → user). This is
 *      the normal case for every protected endpoint.
 *   2. An explicit `X-Tenant` header (slug or hostname) — used by the few
 *      pre-auth endpoints that still need a workspace (e.g. public admission
 *      submission). Login does NOT need this: users have globally-unique emails.
 *
 * Like the web ResolveTenant middleware, it primes spatie's team id so all
 * role/permission checks are scoped to the resolved tenant.
 */
class ResolveTenantForApi
{
    public function __construct(
        protected TenantContext $context,
        protected TenantResolver $resolver,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->fromUser($request) ?? $this->fromHeader($request);

        if ($tenant === null) {
            return response()->json([
                'success' => false,
                'message' => 'No workspace context. Authenticate, or send an X-Tenant header.',
                'errors'  => null,
            ], 400);
        }

        if ($tenant->status === Tenant::STATUS_SUSPENDED) {
            return response()->json([
                'success' => false,
                'message' => 'This workspace is suspended.',
                'errors'  => null,
            ], 403);
        }

        $this->context->set($tenant);
        $this->primeTeam($tenant);

        return $next($request);
    }

    protected function fromUser(Request $request): ?Tenant
    {
        $user = $request->user();

        if ($user === null || $user->tenant_id === null) {
            return null;
        }

        return Tenant::find($user->tenant_id);
    }

    protected function fromHeader(Request $request): ?Tenant
    {
        $key = $request->header('X-Tenant');

        if (! $key) {
            return null;
        }

        // Accept either a hostname (peace.localhost) or a bare slug (peace).
        return $this->resolver->resolve($key)
            ?? Tenant::where('slug', $key)->first();
    }

    protected function primeTeam(Tenant $tenant): void
    {
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($tenant->getKey());
        } else {
            app(\Spatie\Permission\PermissionRegistrar::class)
                ->setPermissionsTeamId($tenant->getKey());
        }
    }
}
