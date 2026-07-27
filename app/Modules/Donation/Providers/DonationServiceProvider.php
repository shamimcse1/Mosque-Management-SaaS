<?php

namespace App\Modules\Donation\Providers;

use App\Modules\Donation\Listeners\SeedDonationCategories;
use App\Modules\Tenancy\Events\TenantProvisioned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class DonationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Hook into the tenant lifecycle to seed default donation categories.
        Event::listen(TenantProvisioned::class, SeedDonationCategories::class);
    }
}
