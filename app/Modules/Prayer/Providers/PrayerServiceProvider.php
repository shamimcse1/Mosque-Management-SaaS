<?php

namespace App\Modules\Prayer\Providers;

use App\Modules\Prayer\Listeners\SeedPrayerSettings;
use App\Modules\Tenancy\Events\TenantProvisioned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class PrayerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(TenantProvisioned::class, SeedPrayerSettings::class);
    }
}
