<?php

namespace App\Modules\Billing\Gateways;

use InvalidArgumentException;

/**
 * Resolves a PaymentGateway driver by key from config/billing.php.
 * Reuse the whole billing module in another product by swapping the driver map.
 */
class PaymentGatewayManager
{
    public function driver(?string $key = null): PaymentGateway
    {
        $key ??= config('billing.default_gateway', 'manual');
        $class = config("billing.gateways.{$key}");

        if (! $class) {
            throw new InvalidArgumentException("Unknown payment gateway [{$key}].");
        }

        return app($class);
    }

    /** @return array<string,string> key => label of enabled gateways */
    public function available(): array
    {
        $map = [];
        foreach (array_keys(config('billing.gateways', [])) as $key) {
            $map[$key] = $this->driver($key)->label();
        }

        return $map;
    }
}
