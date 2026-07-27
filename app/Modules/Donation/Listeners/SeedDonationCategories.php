<?php

namespace App\Modules\Donation\Listeners;

use App\Modules\Donation\Models\DonationCategory;
use App\Modules\Tenancy\Events\TenantProvisioned;
use App\Modules\Tenancy\Support\TenantContext;

/**
 * Seeds the default donation categories into a freshly-provisioned tenant.
 * Runs inside the tenant's context so BelongsToTenant stamps tenant_id.
 */
class SeedDonationCategories
{
    public function __construct(protected TenantContext $context) {}

    public function handle(TenantProvisioned $event): void
    {
        $this->context->runAs($event->tenant, function () {
            foreach (array_values(config('donations.default_categories', [])) as $i => $name) {
                DonationCategory::firstOrCreate(
                    ['name' => $name],
                    ['is_active' => true, 'sort_order' => $i + 1],
                );
            }
        });
    }
}
