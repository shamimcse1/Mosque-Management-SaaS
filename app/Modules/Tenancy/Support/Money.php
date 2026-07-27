<?php

namespace App\Modules\Tenancy\Support;

/**
 * Formats an amount in a tenant's currency. Resolves the currency from the
 * active tenant when not given explicitly, so views never hardcode a symbol.
 */
class Money
{
    public static function format(int|float|string|null $amount, ?string $currency = null): string
    {
        $currency ??= app('tenant.context')->get()?->currency ?? config('money.default');
        $symbol = config("money.symbols.{$currency}", $currency.' ');

        return $symbol.number_format((float) $amount, 2);
    }
}
