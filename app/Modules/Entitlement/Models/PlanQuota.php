<?php

namespace App\Modules\Entitlement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanQuota extends Model
{
    protected $fillable = ['plan_id', 'quota_key', 'limit'];

    protected $casts = ['limit' => 'integer'];

    public const UNLIMITED = -1;

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function isUnlimited(): bool
    {
        return (int) $this->limit === self::UNLIMITED;
    }
}
