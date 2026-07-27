<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Janazah\Models\JanazahRecord;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JanazahModuleTest extends TestCase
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

    public function test_admin_can_record_a_janazah(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->post('http://peace.localhost/janazah', [
                'deceased_name' => 'Late Abdur Rahman', 'gender' => 'male', 'age' => 78,
                'date_of_death' => '2026-07-11', 'status' => 'scheduled',
            ])
            ->assertRedirect(route('janazah.index'));

        $this->assertSame(1, JanazahRecord::withoutTenant()->where('tenant_id', $tenant->id)->count());
    }

    public function test_validation_requires_name_and_date(): void
    {
        ['admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->post('http://peace.localhost/janazah', ['status' => 'pending'])
            ->assertSessionHasErrors(['deceased_name', 'date_of_death']);
    }

    public function test_records_are_isolated_per_tenant(): void
    {
        ['admin' => $peaceAdmin] = $this->makeTenant('peace');
        ['tenant' => $noor] = $this->makeTenant('noor');
        app(TenantContext::class)->runAs($noor, fn () => JanazahRecord::create([
            'deceased_name' => 'Noor Deceased', 'date_of_death' => '2026-07-01', 'status' => 'pending',
        ]));

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/janazah')
            ->assertOk()
            ->assertDontSee('Noor Deceased');
    }

    public function test_imam_role_can_manage_janazah(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();
        $imam = app(TenantContext::class)->runAs($tenant, function () use ($tenant) {
            $user = User::create([
                'tenant_id' => $tenant->id, 'name' => 'Imam Sahib',
                'email' => 'imam@peace.test', 'password' => bcrypt('password'),
            ]);
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
            $user->assignRole('Imam');

            return $user;
        });

        $this->actingAs($imam)->get('http://peace.localhost/janazah-create')->assertOk();
    }

    public function test_viewer_can_open_the_janazah_guide(): void
    {
        ['admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->get('http://peace.localhost/janazah-guide')
            ->assertOk()
            ->assertSee('Salat al-Janazah');
    }

    public function test_revoked_janazah_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.janazah', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/janazah')->assertForbidden();
    }
}
