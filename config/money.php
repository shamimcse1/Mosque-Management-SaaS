<?php

return [
    // Fallback when no tenant is in context (e.g. platform aggregates).
    'default' => env('DEFAULT_CURRENCY', 'BDT'),

    // ISO code => display symbol.
    'symbols' => [
        'BDT' => '৳',
        'USD' => '$',
        'GBP' => '£',
        'EUR' => '€',
        'INR' => '₹',
        'PKR' => '₨',
        'SAR' => 'SAR ',
        'AED' => 'AED ',
        'MYR' => 'RM ',
        'IDR' => 'Rp ',
        'TRY' => '₺',
        'NGN' => '₦',
    ],
];
