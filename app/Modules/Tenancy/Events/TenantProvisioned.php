<?php

namespace App\Modules\Tenancy\Events;

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired once a tenant has been fully provisioned (workspace, domain, plan,
 * roles, admin). Feature modules listen for this to seed their own per-tenant
 * defaults WITHOUT the provisioner needing to know they exist — keeping the
 * Tenancy module decoupled from downstream modules.
 */
class TenantProvisioned
{
    use Dispatchable;

    public function __construct(public Tenant $tenant) {}
}
