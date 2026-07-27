<?php

namespace App\Modules\Donation\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A fundraising campaign. "Raised" is derived from donations recorded against the
 * linked donation category, so campaigns reuse the existing donation flow.
 */
class Campaign extends Model
{
    use BelongsToTenant;

    protected $fillable = ['title', 'description', 'goal_amount', 'donation_category_id', 'is_active', 'sort_order'];

    protected $casts = [
        'goal_amount' => 'decimal:2',
        'is_active'   => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(DonationCategory::class, 'donation_category_id');
    }

    public function raisedAmount(): float
    {
        if (! $this->donation_category_id) {
            return 0.0;
        }

        return (float) Donation::where('donation_category_id', $this->donation_category_id)->sum('amount');
    }

    public function progressPercent(): int
    {
        $goal = (float) $this->goal_amount;
        if ($goal <= 0) {
            return 0;
        }

        return (int) min(100, round($this->raisedAmount() / $goal * 100));
    }
}
