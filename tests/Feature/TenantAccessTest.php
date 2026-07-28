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

class TenantAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    protected function makeTenant(string $slug): Tenant
    {
        return app(TenantProvisioner::class)->provision(
            tenantData: ['name' => ucfirst($slug).' Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );
    }

    public function test_tenant_user_login_redirects_to_their_subdomain(): void
    {
        $this->makeTenant('peace');

        // Logging in on the CENTRAL domain must still land on the mosque's own
        // subdomain dashboard (this is the bug that produced a 404).
        $this->post('http://localhost/login', [
            'email' => 'admin@peace.test',
            'password' => 'password',
        ])->assertRedirect('http://peace.localhost/dashboard');
    }

    public function test_platform_admin_login_redirects_to_control_plane(): void
    {
        User::create([
            'name' => 'Owner', 'email' => 'owner@platform.test',
            'password' => Hash::make('password'), 'is_platform_admin' => true,
        ]);

        $this->post('http://localhost/login', [
            'email' => 'owner@platform.test',
            'password' => 'password',
        ])->assertRedirect(route('platform.dashboard'));
    }

    public function test_user_cannot_access_another_tenants_workspace(): void
    {
        $this->makeTenant('peace');
        $this->makeTenant('noor');
        $peaceAdmin = User::where('email', 'admin@peace.test')->first();

        // Shared session cookie means the request reaches noor's app authenticated,
        // but the member guard blocks the cross-tenant access.
        $this->actingAs($peaceAdmin)
            ->get('http://noor.localhost/dashboard')
            ->assertForbidden();
    }

    public function test_user_can_access_their_own_workspace(): void
    {
        $this->makeTenant('peace');
        $peaceAdmin = User::where('email', 'admin@peace.test')->first();

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/dashboard')
            ->assertOk();
    }

    public function test_dashboard_shows_operational_widgets_for_the_admin(): void
    {
        $this->makeTenant('peace'); // Professional plan → all modules
        $admin = User::where('email', 'admin@peace.test')->first();

        $this->actingAs($admin)->get('http://peace.localhost/dashboard')->assertOk()
            ->assertSee('Assalamu Alaikum')
            ->assertSee('Donations (this month)')
            ->assertSee('Upcoming events')
            ->assertSee('Recent donations')
            ->assertSee('Your plan');
    }
}
