<?php

namespace App\Modules\Entitlement\Services;

use App\Modules\Entitlement\Models\TenantFeatureOverride;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\TenantContext;

/**
 * The entitlements engine.
 *
 * Resolves what a tenant is allowed to do by combining, in priority order:
 *   1. Per-tenant overrides (bespoke deals)          — highest priority
 *   2. The tenant's plan features / quotas
 *   3. Deny-by-default                               — lowest priority
 *
 * Usage:
 *   app(Entitlements::class)->can('module.education');
 *   app(Entitlements::class)->withinQuota('members', $currentCount);
 *
 * Or via the Tenant helper methods / the @feature Blade directive.
 */
class Entitlements
{
    /** @var array<int,array<string,bool>> resolved feature maps, keyed by tenant id */
    protected array $featureCache = [];

    /** @var array<int,array<string,int>> resolved quota maps, keyed by tenant id */
    protected array $quotaCache = [];

    public function __construct(protected TenantContext $context) {}

    public function can(string $featureKey, ?Tenant $tenant = null): bool
    {
        $tenant = $this->tenant($tenant);

        if (! $tenant) {
            return false;
        }

        return $this->features($tenant)[$featureKey] ?? false;
    }

    public function quota(string $quotaKey, ?Tenant $tenant = null): int
    {
        $tenant = $this->tenant($tenant);

        if (! $tenant) {
            return 0;
        }

        return $this->quotas($tenant)[$quotaKey] ?? 0;
    }

    /**
     * Is the tenant still under the cap for $quotaKey given $currentUsage?
     * A limit of -1 (UNLIMITED) always passes.
     */
    public function withinQuota(string $quotaKey, int $currentUsage, ?Tenant $tenant = null): bool
    {
        $limit = $this->quota($quotaKey, $tenant);

        if ($limit < 0) {
            return true;
        }

        return $currentUsage < $limit;
    }

    /** @return array<string,bool> feature key => granted */
    public function features(Tenant $tenant): array
    {
        return $this->featureCache[$tenant->getKey()] ??= $this->resolveFeatures($tenant);
    }

    /** @return array<string,int> quota key => limit */
    public function quotas(Tenant $tenant): array
    {
        return $this->quotaCache[$tenant->getKey()] ??= $this->resolveQuotas($tenant);
    }

    public function flush(?Tenant $tenant = null): void
    {
        if ($tenant) {
            unset($this->featureCache[$tenant->getKey()], $this->quotaCache[$tenant->getKey()]);

            return;
        }

        $this->featureCache = [];
        $this->quotaCache = [];
    }

    protected function resolveFeatures(Tenant $tenant): array
    {
        $plan = $tenant->subscription?->plan;

        // Base: every registered feature defaults to false.
        $map = array_fill_keys(array_keys(config('features.features', [])), false);

        if ($plan) {
            foreach ($plan->featureKeys() as $key) {
                $map[$key] = true;
            }
        }

        // Overrides win.
        $overrides = $tenant->featureOverrides
            ->where('type', TenantFeatureOverride::TYPE_FEATURE);

        foreach ($overrides as $override) {
            $map[$override->key] = (bool) $override->enabled;
        }

        return $map;
    }

    protected function resolveQuotas(Tenant $tenant): array
    {
        $plan = $tenant->subscription?->plan;

        // Base: unregistered quota keys default to 0 (nothing allowed).
        $map = array_fill_keys(array_keys(config('features.quotas', [])), 0);

        if ($plan) {
            foreach ($plan->quotaMap() as $key => $limit) {
                $map[$key] = (int) $limit;
            }
        }

        $overrides = $tenant->featureOverrides
            ->where('type', TenantFeatureOverride::TYPE_QUOTA);

        foreach ($overrides as $override) {
            $map[$override->key] = (int) $override->limit;
        }

        return $map;
    }

    protected function tenant(?Tenant $tenant): ?Tenant
    {
        return $tenant ?? $this->context->get();
    }
}
