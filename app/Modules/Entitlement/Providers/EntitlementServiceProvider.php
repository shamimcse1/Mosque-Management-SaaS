<?php

namespace App\Modules\Entitlement\Providers;

use App\Modules\Entitlement\Services\Entitlements;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class EntitlementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Entitlements::class);
    }

    public function boot(): void
    {
        /*
         * Blade gate for the current tenant:
         *
         *   @feature('module.education')
         *       <a href="...">Education</a>
         *   @endfeature
         */
        Blade::if('feature', function (string $key): bool {
            return app(Entitlements::class)->can($key);
        });
    }
}
