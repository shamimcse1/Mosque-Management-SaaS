<?php

namespace App\Modules\Billing\Events;

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when a tenant is suspended (dunning or manual). The Notification module
 * listens for this to alert the tenant's admins.
 */
class TenantSuspended
{
    use Dispatchable;

    public function __construct(public Tenant $tenant, public string $reason = 'overdue') {}
}
