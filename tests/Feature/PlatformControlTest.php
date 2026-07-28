<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    protected function platformAdmin(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@platform.test',
            'password' => Hash::make('password'), 'is_platform_admin' => true,
        ]);
    }

    public function test_non_platform_user_is_forbidden_from_control_plane(): void
    {
        $user = User::factory()->create(); // not a platform admin

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_platform_admin_sees_the_overview(): void
    {
        $this->actingAs($this->platformAdmin())->get('/admin')
            ->assertOk()
            ->assertSee('Overview')
            ->assertSee('Monthly Recurring Revenue')
            ->assertSee('Collected this month')
            ->assertSee('Tenant Health')
            ->assertSee('Plan Mix')
            ->assertSee('Trials Ending Soon')
            ->assertSee('Recent Invoices');
    }

    public function test_platform_admin_can_create_a_tenant(): void
    {
        $plan = Plan::where('slug', 'starter')->first();

        $this->actingAs($this->platformAdmin())
            ->post('/admin/tenants', [
                'name' => 'Al-Noor Mosque', 'slug' => 'al-noor', 'plan_id' => $plan->id,
                'admin_name' => 'Imam', 'admin_email' => 'imam@al-noor.test', 'admin_password' => 'secret123',
            ])
            ->assertRedirect(route('platform.tenants.index'));

        $tenant = Tenant::where('slug', 'al-noor')->first();
        $this->assertNotNull($tenant);
        $this->assertDatabaseHas('domains', ['tenant_id' => $tenant->id, 'hostname' => 'al-noor.localhost']);
        $this->assertDatabaseHas('users', ['email' => 'imam@al-noor.test', 'tenant_id' => $tenant->id]);
        $this->assertNotNull($tenant->subscription); // plan assigned
    }

    public function test_platform_admin_can_suspend_a_tenant_and_it_blocks_access(): void
    {
        $tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => 'peace'],
            adminData:  ['name' => 'Admin', 'email' => 'admin@peace.test', 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );
        $mosqueAdmin = User::where('email', 'admin@peace.test')->first();

        $this->actingAs($this->platformAdmin())
            ->post(route('platform.tenants.suspend', $tenant))
            ->assertRedirect();

        $this->assertSame(Tenant::STATUS_SUSPENDED, $tenant->refresh()->status);

        // The mosque admin can no longer reach the suspended workspace.
        $this->actingAs($mosqueAdmin)
            ->get('http://peace.localhost/dashboard')
            ->assertForbidden();
    }

    public function test_platform_admin_can_toggle_the_public_donate_section(): void
    {
        $tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => 'peace'],
            adminData:  ['name' => 'Admin', 'email' => 'admin@peace.test', 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );

        $this->assertTrue($tenant->donate_public_visible); // default on

        $admin = $this->platformAdmin();

        $this->actingAs($admin)
            ->post(route('platform.tenants.donate-toggle', $tenant))
            ->assertRedirect();
        $this->assertFalse($tenant->refresh()->donate_public_visible);

        // Toggling again restores it.
        $this->actingAs($admin)
            ->post(route('platform.tenants.donate-toggle', $tenant));
        $this->assertTrue($tenant->refresh()->donate_public_visible);
    }

    public function test_public_can_self_signup_a_mosque(): void
    {
        $plan = Plan::where('slug', 'starter')->first();

        $this->get('/signup')->assertOk()->assertSee('Create your mosque workspace');

        $response = $this->post('/signup', [
            'name' => 'Green Mosque', 'slug' => 'green', 'plan_id' => $plan->id,
            'admin_name' => 'Founder', 'admin_email' => 'founder@green.test',
            'admin_password' => 'secret123', 'admin_password_confirmation' => 'secret123',
        ]);

        // Redirects the new admin to their own subdomain login.
        $response->assertRedirect('http://green.localhost/login');

        $this->assertDatabaseHas('tenants', ['slug' => 'green', 'status' => Tenant::STATUS_TRIAL]);
        $this->assertDatabaseHas('users', ['email' => 'founder@green.test']);
    }
}
