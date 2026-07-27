<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Staff\Models\Staff;
use App\Modules\Staff\Models\StaffLeave;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StaffModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    /** @return array{tenant: Tenant, admin: User} */
    protected function makeTenant(string $slug = 'peace'): array
    {
        $tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );

        return ['tenant' => $tenant, 'admin' => User::where('email', "admin@{$slug}.test")->first()];
    }

    protected function makeStaff(Tenant $tenant, array $attrs = []): Staff
    {
        return app(TenantContext::class)->runAs($tenant, fn () => Staff::create($attrs + [
            'name' => 'Imam', 'monthly_salary' => 30000, 'status' => 'active',
        ]));
    }

    public function test_admin_can_create_staff(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->post('http://peace.localhost/staff', ['name' => 'New Imam', 'status' => 'active'])
            ->assertRedirect();

        $this->assertSame(1, Staff::withoutTenant()->where('tenant_id', $tenant->id)->count());
    }

    public function test_staff_quota_is_enforced(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $this->makeStaff($tenant);
        $tenant->featureOverrides()->create(['type' => 'quota', 'key' => 'staff', 'limit' => 1]);

        $this->actingAs($admin)
            ->get('http://peace.localhost/staff-create')
            ->assertForbidden();
    }

    public function test_salary_payment_is_recorded_and_month_is_unique(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $staff = $this->makeStaff($tenant);

        $payload = ['period' => '2026-06', 'amount' => '30000', 'method' => 'cash', 'paid_at' => '2026-06-30'];

        $this->actingAs($admin)->post("http://peace.localhost/staff/{$staff->id}/salaries", $payload)->assertRedirect();
        $this->assertSame(1, $staff->salaries()->count());

        // Second payment for the same month is rejected.
        $this->actingAs($admin)
            ->post("http://peace.localhost/staff/{$staff->id}/salaries", $payload)
            ->assertSessionHasErrors('period');
        $this->assertSame(1, $staff->fresh()->salaries()->count());
    }

    public function test_leave_can_be_added_then_approved(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $staff = $this->makeStaff($tenant);

        $this->actingAs($admin)->post("http://peace.localhost/staff/{$staff->id}/leaves", [
            'type' => 'sick', 'start_date' => '2026-05-01', 'end_date' => '2026-05-03',
        ])->assertRedirect();

        $leave = $staff->leaves()->first();
        $this->assertSame('pending', $leave->status);
        $this->assertSame(3, $leave->days()); // inclusive

        $this->actingAs($admin)
            ->post("http://peace.localhost/staff/{$staff->id}/leaves/{$leave->id}/approve")
            ->assertRedirect();

        $this->assertSame('approved', $leave->fresh()->status);
    }

    public function test_staff_is_isolated_per_tenant(): void
    {
        ['admin' => $peaceAdmin] = $this->makeTenant('peace');
        ['tenant' => $noor] = $this->makeTenant('noor');
        $this->makeStaff($noor, ['name' => 'Noor Imam']);

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/staff')
            ->assertOk()
            ->assertDontSee('Noor Imam');
    }

    public function test_revoked_staff_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.staff', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/staff')->assertForbidden();
    }
}
