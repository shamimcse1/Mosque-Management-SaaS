<?php

namespace App\Modules\Tenancy\Services;

use App\Models\User;
use App\Modules\Access\Services\RoleProvisioner;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Entitlement\Models\Subscription;
use App\Modules\Tenancy\Events\TenantProvisioned;
use App\Modules\Tenancy\Models\Domain;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * End-to-end tenant onboarding. One transactional call that produces a fully
 * usable workspace: tenant row, primary subdomain, plan subscription, seeded
 * role templates, and the first Mosque Admin user.
 *
 * Reuse this from the self-signup controller, an admin "create mosque" screen,
 * console commands, and seeders — a single provisioning path everywhere.
 */
class TenantProvisioner
{
    public function __construct(
        protected RoleProvisioner $roles,
        protected TenantContext $context,
    ) {}

    /**
     * @param  array{name:string,slug?:string,currency?:string,locale?:string,timezone?:string}  $tenantData
     * @param  array{name:string,email:string,password:string}  $adminData
     */
    public function provision(array $tenantData, array $adminData, ?Plan $plan = null): Tenant
    {
        $tenant = DB::transaction(function () use ($tenantData, $adminData, $plan) {
            $slug = $tenantData['slug'] ?? Str::slug($tenantData['name']);
            $trialDays = config('tenancy.trial.days', 14);
            $graceDays = config('tenancy.trial.grace_days', 7);

            $tenant = Tenant::create([
                'name'          => $tenantData['name'],
                'slug'          => $slug,
                'status'        => Tenant::STATUS_TRIAL,
                'trial_ends_at' => now()->addDays($trialDays),
                'grace_ends_at' => now()->addDays($trialDays + $graceDays),
                'currency'      => $tenantData['currency'] ?? 'BDT',
                'locale'        => $tenantData['locale'] ?? 'en',
                'timezone'      => $tenantData['timezone'] ?? 'Asia/Dhaka',
            ]);

            // Primary subdomain, e.g. {slug}.{first central domain}.
            $central = config('tenancy.central_domains')[0] ?? 'localhost';
            Domain::create([
                'tenant_id'   => $tenant->id,
                'hostname'    => $slug.'.'.$central,
                'is_primary'  => true,
                'is_custom'   => false,
                'verified_at' => now(),
            ]);

            // Assign a plan (defaults to the first active plan) so entitlements resolve.
            $plan ??= Plan::where('is_active', true)->orderBy('sort_order')->first();
            if ($plan) {
                Subscription::create([
                    'tenant_id'     => $tenant->id,
                    'plan_id'       => $plan->id,
                    'billing_cycle' => Subscription::CYCLE_MONTHLY,
                    'status'        => 'active',
                    'starts_at'     => now(),
                ]);
            }

            // Seed the tenant's editable role templates.
            $this->roles->provision($tenant);

            // First admin user, scoped to this tenant and granted "Mosque Admin".
            $admin = User::create([
                'tenant_id' => $tenant->id,
                'name'      => $adminData['name'],
                'email'     => $adminData['email'],
                'password'  => Hash::make($adminData['password']),
            ]);

            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
            $admin->assignRole('Mosque Admin');

            return $tenant->refresh();
        });

        // After commit: let feature modules seed their own per-tenant defaults
        // without the provisioner needing to know they exist.
        TenantProvisioned::dispatch($tenant);

        return $tenant;
    }
}
