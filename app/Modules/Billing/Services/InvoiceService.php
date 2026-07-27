<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Events\InvoiceRaised;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Entitlement\Models\Subscription;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Generates invoices for a tenant's subscription. Pricing comes from the plan
 * and billing cycle; an optional coupon is applied to the subtotal.
 */
class InvoiceService
{
    public function __construct(protected TenantContext $context) {}

    public function generateForSubscription(Subscription $subscription, ?Coupon $coupon = null): Invoice
    {
        $tenant = $subscription->tenant;
        $plan = $subscription->plan;

        $yearly = $subscription->billing_cycle === Subscription::CYCLE_YEARLY;
        $price = (float) ($yearly ? $plan->price_yearly : $plan->price_monthly);
        $periodDays = $yearly ? 365 : 30;

        $invoice = DB::transaction(function () use ($tenant, $subscription, $plan, $coupon, $price, $periodDays, $yearly) {
            $discount = $coupon && $coupon->isRedeemable() ? $coupon->discountFor($price) : 0.0;
            $total = round($price - $discount, 2);

            $invoice = new Invoice([
                'subscription_id' => $subscription->id,
                'coupon_id'       => $discount > 0 ? $coupon?->id : null,
                'number'          => $this->nextNumber(),
                'status'          => Invoice::STATUS_PENDING,
                'currency'        => $tenant->currency,
                'subtotal'        => $price,
                'discount'        => $discount,
                'total'           => $total,
                'period_start'    => now(),
                'period_end'      => now()->addDays($periodDays),
                'due_at'          => now()->addDays(config('billing.due_days', 7)),
            ]);
            // tenant_id is auto-filled by BelongsToTenant when a context is set;
            // set explicitly so this also works from the platform (no context).
            $invoice->tenant_id = $tenant->id;
            $invoice->save();

            $invoice->items()->create([
                'description' => "{$plan->name} plan — ".($yearly ? 'yearly' : 'monthly'),
                'amount'      => $price,
                'quantity'    => 1,
            ]);

            return $invoice;
        });

        InvoiceRaised::dispatch($invoice);

        return $invoice;
    }

    protected function nextNumber(): string
    {
        $prefix = config('billing.number_prefix', 'INV');
        $seq = Invoice::withoutTenant()->max('id') + 1;

        return sprintf('%s-%s-%05d', $prefix, now()->format('Y'), $seq);
    }
}
