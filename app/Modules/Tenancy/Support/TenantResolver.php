<?php

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Models\Domain;
use App\Modules\Tenancy\Models\Tenant;

/**
 * Resolves a tenant from a request hostname. Shared by the ResolveTenant
 * middleware (which requires a tenant) and public entry points like the root
 * route (which tolerate its absence on the central domain).
 */
class TenantResolver
{
    public function resolve(string $host): ?Tenant
    {
        return $this->byDomain($host) ?? $this->bySubdomainSlug($host);
    }

    /** True when the host is one of the central (non-tenant) domains. */
    public function isCentral(string $host): bool
    {
        return in_array($host, config('tenancy.central_domains', []), true);
    }

    protected function byDomain(string $host): ?Tenant
    {
        return Domain::where('hostname', $host)->first()?->tenant;
    }

    protected function bySubdomainSlug(string $host): ?Tenant
    {
        foreach (config('tenancy.central_domains', []) as $central) {
            if ($host === $central) {
                return null;
            }

            if (str_ends_with($host, '.'.$central)) {
                $slug = str_replace('.'.$central, '', $host);

                return Tenant::where('slug', $slug)->first();
            }
        }

        return null;
    }
}
