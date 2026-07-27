<?php

use App\Modules\Tenancy\Support\Money;

if (! function_exists('money')) {
    /** Format an amount in the active tenant's currency (or a given ISO code). */
    function money(int|float|string|null $amount, ?string $currency = null): string
    {
        return Money::format($amount, $currency);
    }
}
