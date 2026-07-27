<?php

use App\Modules\Billing\Gateways\ManualGateway;

/**
 * Billing configuration.
 *
 * To enable a real gateway: implement App\Modules\Billing\Gateways\PaymentGateway
 * (e.g. StripeGateway) and add it to the `gateways` map below. Per the platform
 * decision, subscription billing uses Stripe / SSLCommerz; those drivers are the
 * intended additions here. `manual` ships enabled so the lifecycle works offline.
 */

return [
    'default_gateway' => env('BILLING_DEFAULT_GATEWAY', 'manual'),

    'gateways' => [
        'manual' => ManualGateway::class,
        // 'stripe'     => \App\Modules\Billing\Gateways\StripeGateway::class,
        // 'sslcommerz' => \App\Modules\Billing\Gateways\SslCommerzGateway::class,
        // 'bkash'      => \App\Modules\Billing\Gateways\BkashGateway::class,
        // 'nagad'      => \App\Modules\Billing\Gateways\NagadGateway::class,
    ],

    'number_prefix' => env('BILLING_INVOICE_PREFIX', 'INV'),

    // Days after issue an invoice is due.
    'due_days' => 7,
];
