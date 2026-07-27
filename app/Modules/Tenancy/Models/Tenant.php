<?php

namespace App\Modules\Tenancy\Models;

use App\Modules\Entitlement\Models\Subscription;
use App\Modules\Entitlement\Models\TenantFeatureOverride;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A tenant = one mosque workspace. This is a platform-level model and is
 * therefore NOT tenant-scoped itself.
 */
class Tenant extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'status', 'trial_ends_at', 'grace_ends_at',
        'currency', 'locale', 'timezone', 'date_format', 'donate_public_visible', 'website_sections',
    ];

    protected $casts = [
        'trial_ends_at'         => 'datetime',
        'grace_ends_at'         => 'datetime',
        'donate_public_visible' => 'boolean',
        'website_sections'      => 'array',
    ];

    public const STATUS_TRIAL     = 'trial';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function featureOverrides(): HasMany
    {
        return $this->hasMany(TenantFeatureOverride::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function onTrial(): bool
    {
        return $this->status === self::STATUS_TRIAL
            && $this->trial_ends_at?->isFuture();
    }

    /**
     * Whether a public-website section is visible for this mosque. Reads the
     * dedicated column for `donate`, the JSON overrides for everything else,
     * and falls back to the config/website.php default.
     */
    public function showsSection(string $key): bool
    {
        if ($key === 'donate') {
            return (bool) $this->donate_public_visible;
        }

        $overrides = $this->website_sections ?? [];
        if (array_key_exists($key, $overrides)) {
            return (bool) $overrides[$key];
        }

        return (bool) config("website.sections.{$key}.default", false);
    }
}
