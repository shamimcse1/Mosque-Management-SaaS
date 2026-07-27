<?php

namespace App\Modules\Tenancy\Concerns;

use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Scopes\TenantScope;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Add to any model that belongs to a single tenant.
 *
 *   class Member extends Model {
 *       use BelongsToTenant;
 *   }
 *
 * It does two things:
 *   1. Registers the global TenantScope so reads are auto-filtered.
 *   2. Auto-fills the tenant key on create from the active TenantContext,
 *      so application code never has to set tenant_id by hand.
 *
 * Override getTenantKeyName() on a model if it uses a non-default column.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (! $model->getAttribute($model->getTenantKeyName())) {
                $tenantId = app(TenantContext::class)->id();

                if ($tenantId !== null) {
                    $model->setAttribute($model->getTenantKeyName(), $tenantId);
                }
            }
        });
    }

    public function getTenantKeyName(): string
    {
        return 'tenant_id';
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, $this->getTenantKeyName());
    }
}
