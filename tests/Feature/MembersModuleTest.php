<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Member\Models\Member;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembersModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    /**
     * Provision a tenant + admin on a plan, optionally seeding members.
     *
     * @return array{tenant: Tenant, admin: User}
     */
    protected function makeTenant(string $slug, string $planSlug = 'professional', int $members = 0): array
    {
        $tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => ucfirst($slug).' Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', $planSlug)->first(),
        );

        app(TenantContext::class)->runAs($tenant, function () use ($members, $slug) {
            for ($i = 1; $i <= $members; $i++) {
                Member::create(['name' => "{$slug} Member {$i}", 'status' => 'active']);
            }
        });

        return ['tenant' => $tenant, 'admin' => User::where('email', "admin@{$slug}.test")->first()];
    }

    public function test_guest_is_redirected_from_tenant_dashboard_to_login(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/dashboard')->assertRedirect('/login');
    }

    public function test_members_list_is_isolated_per_tenant(): void
    {
        ['admin' => $peaceAdmin] = $this->makeTenant('peace', members: 3);
        $this->makeTenant('noor', members: 2);

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/members')
            ->assertOk()
            ->assertSee('peace Member 1')
            ->assertDontSee('noor Member 1');
    }

    public function test_a_revoked_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant('peace');

        $tenant->featureOverrides()->create([
            'type' => 'feature', 'key' => 'module.members', 'enabled' => false,
        ]);

        $this->actingAs($admin)
            ->get('http://peace.localhost/members')
            ->assertForbidden();
    }

    public function test_member_quota_is_enforced_on_create(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant('peace', members: 5);

        $tenant->featureOverrides()->create([
            'type' => 'quota', 'key' => 'members', 'limit' => 5,
        ]);

        $this->actingAs($admin)
            ->get('http://peace.localhost/members/create')
            ->assertForbidden();
    }

    public function test_admin_can_create_a_member(): void
    {
        ['admin' => $admin] = $this->makeTenant('peace');

        $this->actingAs($admin)
            ->post('http://peace.localhost/members', ['name' => 'New Person', 'status' => 'active'])
            ->assertRedirect('http://peace.localhost/members');

        $this->assertTrue(
            Member::withoutTenant()->where('name', 'New Person')->exists()
        );
    }
}
