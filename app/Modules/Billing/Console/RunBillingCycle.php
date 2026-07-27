<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\SubscriptionLifecycle;
use Illuminate\Console\Command;

/**
 * Daily billing cycle: generate due invoices and suspend overdue tenants.
 * Scheduled in routes/console.php; also runnable ad-hoc:  php artisan billing:run-cycle
 */
class RunBillingCycle extends Command
{
    protected $signature = 'billing:run-cycle {--lead-days=7 : Days before cycle end to invoice}';

    protected $description = 'Generate renewal/trial invoices and suspend overdue tenants';

    public function handle(SubscriptionLifecycle $lifecycle): int
    {
        $result = $lifecycle->run(leadDays: (int) $this->option('lead-days'));

        $this->info("Billing cycle complete: {$result['invoiced']} invoiced, {$result['suspended']} suspended.");

        return self::SUCCESS;
    }
}
