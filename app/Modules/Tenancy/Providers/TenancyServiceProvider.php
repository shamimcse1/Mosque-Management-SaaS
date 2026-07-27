<?php

namespace App\Modules\Tenancy\Providers;

use App\Modules\Tenancy\Support\Money;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One tenant context per request/worker lifecycle.
        $this->app->singleton(TenantContext::class);

        // Convenience alias: app('tenant.context').
        $this->app->alias(TenantContext::class, 'tenant.context');
    }

    public function boot(): void
    {
        // @money($amount) / @money($amount, 'USD') — formats in the tenant currency.
        Blade::directive('money', function (string $expression) {
            return "<?php echo \App\Modules\Tenancy\Support\Money::format($expression); ?>";
        });
    }
}
