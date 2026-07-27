<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Finance\Listeners\SeedFinanceCategories;
use App\Modules\Tenancy\Events\TenantProvisioned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(TenantProvisioned::class, SeedFinanceCategories::class);
    }
}
