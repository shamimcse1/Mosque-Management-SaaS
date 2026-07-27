<?php

namespace App\Modules\Prayer\Listeners;

use App\Modules\Prayer\Models\PrayerSetting;
use App\Modules\Tenancy\Events\TenantProvisioned;
use App\Modules\Tenancy\Support\TenantContext;

/**
 * Gives each new tenant a default prayer configuration (Dhaka / Karachi method)
 * that the mosque then adjusts to its own location.
 */
class SeedPrayerSettings
{
    public function __construct(protected TenantContext $context) {}

    public function handle(TenantProvisioned $event): void
    {
        $this->context->runAs($event->tenant, function () use ($event) {
            PrayerSetting::firstOrCreate([], [
                'timezone'       => $event->tenant->timezone ?? 'Asia/Dhaka',
                'iqamah_offsets' => config('prayer.default_iqamah_offsets'),
            ]);
        });
    }
}
