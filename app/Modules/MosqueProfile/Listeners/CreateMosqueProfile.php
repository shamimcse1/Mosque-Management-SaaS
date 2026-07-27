<?php

namespace App\Modules\MosqueProfile\Listeners;

use App\Modules\MosqueProfile\Models\MosqueProfile;
use App\Modules\Tenancy\Events\TenantProvisioned;
use App\Modules\Tenancy\Support\TenantContext;

class CreateMosqueProfile
{
    public function __construct(protected TenantContext $context) {}

    public function handle(TenantProvisioned $event): void
    {
        $this->context->runAs($event->tenant, function () {
            MosqueProfile::firstOrCreate([]);
        });
    }
}
