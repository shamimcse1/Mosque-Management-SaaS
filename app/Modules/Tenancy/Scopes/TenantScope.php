<?php

namespace App\Modules\Tenancy\Scopes;

use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global scope that transparently constrains every query on a tenant-owned
 * model to the currently-active tenant. Applied automatically by the
 * BelongsToTenant trait — models never reference it directly.
 *
 * When no tenant is resolved (e.g. platform/Super-Admin context, console),
 * the scope is a no-op so global queries still work. Guard sensitive
 * platform code accordingly, or call Model::withoutTenant() explicitly.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if (! $context->has()) {
            return;
        }

        $builder->where(
            $model->getTable().'.'.$model->getTenantKeyName(),
            $context->id()
        );
    }

    public function extend(Builder $builder): void
    {
        // Bypass the tenant constraint for a single query.
        $builder->macro('withoutTenant', function (Builder $builder) {
            return $builder->withoutGlobalScope($this);
        });
    }
}
