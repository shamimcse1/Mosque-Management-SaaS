<?php

namespace App\Modules\Entitlement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A subscription plan (Starter / Professional / Enterprise). Platform-level.
 * The features it grants and the quotas it caps live in child tables so plans
 * are fully data-driven and editable without code changes.
 */
class Plan extends Model
{
    protected $table = 'subscription_plans';

    protected $fillable = [
        'name', 'slug', 'price_monthly', 'price_yearly', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_yearly'  => 'decimal:2',
        'is_active'     => 'boolean',
    ];

    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(PlanQuota::class);
    }

    /** @return array<int,string> enabled feature keys */
    public function featureKeys(): array
    {
        return $this->features()->where('enabled', true)->pluck('feature_key')->all();
    }

    /** @return array<string,int> quota key => limit (-1 = unlimited) */
    public function quotaMap(): array
    {
        return $this->quotas()->pluck('limit', 'quota_key')->all();
    }
}
