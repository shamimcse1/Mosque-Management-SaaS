<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Events\TenantSuspended;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Carbon;

/**
 * The recurring-revenue engine. Run daily by the scheduler, it:
 *   1. Generates upcoming invoices for tenants whose cycle is about to end
 *      (trial conversion or paid-subscription renewal), and
 *   2. Suspends tenants that have run past their grace period / renewal without
 *      paying (dunning).
 *
 * Idempotent: a tenant with an outstanding pending invoice is skipped, so
 * running twice in a day never double-invoices. Time is injected for testing.
 */
class SubscriptionLifecycle
{
    public function __construct(protected InvoiceService $invoices) {}

    /** @return array{invoiced:int, suspended:int} */
    public function run(?Carbon $now = null, int $leadDays = 7): array
    {
        $now ??= Carbon::now();

        return [
            'invoiced'  => $this->generateDueInvoices($now, $leadDays),
            'suspended' => $this->suspendOverdue($now),
        ];
    }

    /** Generate an invoice for each tenant whose cycle end is within $leadDays. */
    public function generateDueInvoices(Carbon $now, int $leadDays = 7): int
    {
        $cutoff = $now->copy()->addDays($leadDays);
        $count = 0;

        Tenant::query()
            ->whereIn('status', [Tenant::STATUS_TRIAL, Tenant::STATUS_ACTIVE])
            ->with('subscription')
            ->cursor()
            ->each(function (Tenant $tenant) use ($cutoff, &$count) {
                $subscription = $tenant->subscription;
                if (! $subscription) {
                    return;
                }

                $cycleEnd = $tenant->status === Tenant::STATUS_TRIAL
                    ? $tenant->trial_ends_at
                    : $subscription->ends_at;

                if (! $cycleEnd || $cycleEnd->gt($cutoff)) {
                    return; // not due yet
                }

                if ($this->hasPendingInvoice($tenant)) {
                    return; // already invoiced, awaiting payment
                }

                $this->invoices->generateForSubscription($subscription);
                $count++;
            });

        return $count;
    }

    /** Suspend tenants that have exhausted grace / renewal without paying. */
    public function suspendOverdue(Carbon $now): int
    {
        $count = 0;

        Tenant::query()
            ->whereIn('status', [Tenant::STATUS_TRIAL, Tenant::STATUS_ACTIVE])
            ->with('subscription')
            ->cursor()
            ->each(function (Tenant $tenant) use ($now, &$count) {
                if ($this->shouldSuspend($tenant, $now)) {
                    $tenant->update(['status' => Tenant::STATUS_SUSPENDED]);
                    TenantSuspended::dispatch($tenant, 'overdue');
                    $count++;
                }
            });

        return $count;
    }

    protected function shouldSuspend(Tenant $tenant, Carbon $now): bool
    {
        if ($tenant->status === Tenant::STATUS_TRIAL) {
            // Trial past its grace window with nothing paid.
            return $tenant->grace_ends_at
                && $tenant->grace_ends_at->lt($now)
                && ! $this->hasPaidInvoice($tenant);
        }

        // Active subscription whose paid period has lapsed with no fresh payment.
        $subscription = $tenant->subscription;
        if (! $subscription || ! $subscription->ends_at || $subscription->ends_at->gte($now)) {
            return false;
        }

        $latest = Invoice::withoutTenant()->where('tenant_id', $tenant->id)->latest('id')->first();

        return ! $latest || ! $latest->isPaid();
    }

    protected function hasPendingInvoice(Tenant $tenant): bool
    {
        return Invoice::withoutTenant()
            ->where('tenant_id', $tenant->id)
            ->where('status', Invoice::STATUS_PENDING)
            ->exists();
    }

    protected function hasPaidInvoice(Tenant $tenant): bool
    {
        return Invoice::withoutTenant()
            ->where('tenant_id', $tenant->id)
            ->where('status', Invoice::STATUS_PAID)
            ->exists();
    }
}
