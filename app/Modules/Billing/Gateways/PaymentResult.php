<?php

namespace App\Modules\Billing\Gateways;

/**
 * Outcome of a gateway charge attempt. `redirectUrl` is set when a gateway
 * needs to hand off to a hosted checkout page (Stripe/SSLCommerz/bKash/Nagad);
 * for synchronous gateways (manual) it stays null and `succeeded` is decisive.
 */
class PaymentResult
{
    public function __construct(
        public bool $succeeded,
        public ?string $reference = null,
        public ?string $redirectUrl = null,
        public string $status = 'succeeded',
        public ?string $message = null,
        public array $meta = [],
    ) {}

    public static function success(string $reference, array $meta = []): self
    {
        return new self(true, $reference, null, 'succeeded', null, $meta);
    }

    public static function redirect(string $url, string $reference): self
    {
        return new self(false, $reference, $url, 'pending', null);
    }

    public static function failure(string $message): self
    {
        return new self(false, null, null, 'failed', $message);
    }
}
