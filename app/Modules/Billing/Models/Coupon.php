<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Platform-global discount coupon (not tenant-scoped). Applied to invoices at
 * generation time.
 */
class Coupon extends Model
{
    protected $fillable = [
        'code', 'type', 'value', 'max_redemptions', 'redeemed_count', 'expires_at', 'is_active',
    ];

    protected $casts = [
        'value'      => 'decimal:2',
        'expires_at' => 'datetime',
        'is_active'  => 'boolean',
    ];

    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED   = 'fixed';

    public function isRedeemable(?Carbon $now = null): bool
    {
        $now ??= Carbon::now();

        if (! $this->is_active) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->lt($now)) {
            return false;
        }
        if ($this->max_redemptions !== null && $this->redeemed_count >= $this->max_redemptions) {
            return false;
        }

        return true;
    }

    /** Discount amount for a given subtotal, never exceeding the subtotal. */
    public function discountFor(float $subtotal): float
    {
        $discount = $this->type === self::TYPE_PERCENT
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        return round(min($discount, $subtotal), 2);
    }
}
