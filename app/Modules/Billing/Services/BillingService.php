<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Gateways\PaymentGatewayManager;
use App\Modules\Billing\Gateways\PaymentResult;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates paying an invoice through a gateway and applying the business
 * consequences of success: mark the invoice paid, extend/activate the
 * subscription and tenant, and burn a coupon redemption.
 */
class BillingService
{
    public function __construct(protected PaymentGatewayManager $gateways) {}

    /**
     * @return array{payment: Payment, result: PaymentResult}
     */
    public function pay(Invoice $invoice, string $gatewayKey, array $data = []): array
    {
        $gateway = $this->gateways->driver($gatewayKey);

        $payment = new Payment([
            'invoice_id' => $invoice->id,
            'gateway'    => $gateway->key(),
            'amount'     => $invoice->total,
            'currency'   => $invoice->currency,
            'status'     => Payment::STATUS_PENDING,
        ]);
        $payment->tenant_id = $invoice->tenant_id;
        $payment->save();

        $result = $gateway->charge($invoice, $data);

        if ($result->succeeded) {
            $payment->update([
                'status'    => Payment::STATUS_SUCCEEDED,
                'reference' => $result->reference,
                'meta'      => $result->meta,
                'paid_at'   => now(),
            ]);
            $this->markInvoicePaid($invoice);
        } elseif ($result->status === 'failed') {
            $payment->update(['status' => Payment::STATUS_FAILED, 'meta' => ['message' => $result->message]]);
        } else {
            // pending (redirect handoff) — reference kept for reconciliation.
            $payment->update(['reference' => $result->reference]);
        }

        return ['payment' => $payment, 'result' => $result];
    }

    /** Apply the consequences of a fully-paid invoice. */
    public function markInvoicePaid(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice->update(['status' => Invoice::STATUS_PAID, 'paid_at' => now()]);

            if ($subscription = $invoice->subscription) {
                $subscription->update([
                    'status'    => 'active',
                    'starts_at' => $subscription->starts_at ?? $invoice->period_start,
                    'ends_at'   => $invoice->period_end,
                ]);
            }

            // Activate the tenant workspace (out of trial / un-suspend).
            $invoice->tenant?->update(['status' => Tenant::STATUS_ACTIVE]);

            if ($coupon = $invoice->coupon) {
                $coupon->increment('redeemed_count');
            }
        });
    }
}
