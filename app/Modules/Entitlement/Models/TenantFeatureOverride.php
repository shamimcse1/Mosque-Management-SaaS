<?php

namespace App\Modules\Entitlement\Models;

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-tenant override of a feature flag or quota, for bespoke deals that
 * differ from the tenant's plan. Takes precedence over plan values.
 *
 *  - type = 'feature': `enabled` grants/revokes the feature_key.
 *  - type = 'quota'  : `limit`  overrides the numeric cap for that key.
 */
class TenantFeatureOverride extends Model
{
    protected $fillable = ['tenant_id', 'type', 'key', 'enabled', 'limit'];

    protected $casts = [
        'enabled' => 'boolean',
        'limit'   => 'integer',
    ];

    public const TYPE_FEATURE = 'feature';
    public const TYPE_QUOTA   = 'quota';

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
