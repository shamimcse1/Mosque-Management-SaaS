<?php

namespace App\Modules\MosqueProfile\Providers;

use App\Modules\MosqueProfile\Listeners\CreateMosqueProfile;
use App\Modules\Tenancy\Events\TenantProvisioned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class MosqueProfileServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(TenantProvisioned::class, CreateMosqueProfile::class);
    }
}
