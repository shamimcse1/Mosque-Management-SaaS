<?php

namespace App\Modules\Notification\Support;

use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Collection;

/**
 * Resolves which users receive tenant-level notifications. The `users` table
 * holds only login accounts (staff/admins) — members are a separate model — so
 * a tenant's users are exactly the people who should hear about billing events.
 */
class TenantRecipients
{
    /** @return Collection<int,User> */
    public static function forTenant(Tenant $tenant): Collection
    {
        return User::where('tenant_id', $tenant->id)
            ->where('is_platform_admin', false)
            ->get();
    }
}
