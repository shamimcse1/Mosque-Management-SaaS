<?php

namespace App\Modules\Entitlement\Models;

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Links a tenant to its current plan. Billing details (invoices, payments)
 * are Phase-3; in Phase-1 this simply records which plan a tenant is on so
 * the entitlements engine knows what to grant.
 */
class Subscription extends Model
{
    protected $fillable = [
        'tenant_id', 'plan_id', 'billing_cycle', 'status', 'starts_at', 'ends_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
    ];

    public const CYCLE_MONTHLY = 'monthly';
    public const CYCLE_YEARLY  = 'yearly';

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
