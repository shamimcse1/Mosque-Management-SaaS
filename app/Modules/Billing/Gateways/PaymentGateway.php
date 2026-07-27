<?php

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Models\Invoice;

/**
 * Contract every payment gateway implements. Add a real gateway (Stripe,
 * SSLCommerz, bKash, Nagad) by implementing this interface and registering the
 * class in config/billing.php — no billing-service changes required.
 */
interface PaymentGateway
{
    /** Machine key, e.g. 'manual', 'stripe'. */
    public function key(): string;

    /** Human label for the UI. */
    public function label(): string;

    /**
     * Attempt to charge the invoice. Synchronous gateways return a succeeded
     * result immediately; hosted-checkout gateways return a redirect result.
     */
    public function charge(Invoice $invoice, array $data = []): PaymentResult;
}
