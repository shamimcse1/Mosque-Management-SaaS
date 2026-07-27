<?php

namespace App\Modules\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Maps a hostname to a tenant. Covers both the platform subdomain
 * (peace.mosqueapp.com) and verified custom/white-label domains.
 */
class Domain extends Model
{
    protected $fillable = ['tenant_id', 'hostname', 'is_primary', 'is_custom', 'verified_at'];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_custom'  => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }
}
