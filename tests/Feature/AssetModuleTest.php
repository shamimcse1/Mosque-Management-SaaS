<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Asset\Models\Asset;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AssetModuleTest extends TestCase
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

    protected function makeAsset(Tenant $tenant, array $attrs = []): Asset
    {
        return app(TenantContext::class)->runAs($tenant, fn () => Asset::create($attrs + [
            'name' => 'Generator', 'category' => 'generator', 'status' => 'in_use', 'purchase_cost' => 1000,
        ]));
    }

    public function test_warranty_status_helper(): void
    {
        $under = new Asset(['warranty_until' => Carbon::parse('2099-01-01')]);
        $expired = new Asset(['warranty_until' => Carbon::parse('2020-01-01')]);
        $none = new Asset();

        $this->assertTrue($under->underWarranty());
        $this->assertFalse($expired->underWarranty());
        $this->assertFalse($none->underWarranty());
    }

    public function test_admin_can_register_an_asset(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->post('http://peace.localhost/assets', ['name' => 'CCTV Cam', 'category' => 'cctv', 'status' => 'in_use'])
            ->assertRedirect();

        $this->assertSame(1, Asset::withoutTenant()->where('tenant_id', $tenant->id)->count());
    }

    public function test_maintenance_can_be_logged_and_adds_to_lifetime_cost(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $asset = $this->makeAsset($tenant, ['purchase_cost' => 1000]);

        $this->actingAs($admin)
            ->post("http://peace.localhost/assets/{$asset->id}/maintenances", [
                'performed_on' => '2026-06-01', 'description' => 'Service', 'cost' => '250',
            ])
            ->assertRedirect();

        $this->assertSame(1, $asset->maintenances()->count());
        $this->assertSame(1250.0, app(TenantContext::class)->runAs($tenant, fn () => $asset->fresh()->totalCost()));
    }

    public function test_assets_are_isolated_per_tenant(): void
    {
        ['admin' => $peaceAdmin] = $this->makeTenant('peace');
        ['tenant' => $noor] = $this->makeTenant('noor');
        $this->makeAsset($noor, ['name' => 'Noor Fan', 'category' => 'fan']);

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/assets')
            ->assertOk()
            ->assertDontSee('Noor Fan');
    }

    public function test_revoked_assets_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.assets', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/assets')->assertForbidden();
    }
}
