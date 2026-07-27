<?php

namespace App\Modules\Billing\Providers;

use App\Modules\Billing\Console\RunBillingCycle;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register the module's console command (not auto-discovered from app/Modules).
        $this->commands([RunBillingCycle::class]);
    }

    public function boot(): void
    {
        // Schedule the daily billing cycle.
        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);
            $schedule->command('billing:run-cycle')->dailyAt('02:00')->withoutOverlapping();
        });
    }
}
