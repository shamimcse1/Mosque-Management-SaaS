<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Donation\Models\Donation;
use App\Modules\Donation\Models\DonationCategory;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationsModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    /** @return array{tenant: Tenant, admin: User} */
    protected function makeTenant(string $slug, string $planSlug = 'professional'): array
    {
        $tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => ucfirst($slug).' Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', $planSlug)->first(),
        );

        return ['tenant' => $tenant, 'admin' => User::where('email', "admin@{$slug}.test")->first()];
    }

    public function test_default_categories_are_seeded_via_the_tenant_event(): void
    {
        ['tenant' => $tenant] = $this->makeTenant('peace');

        app(TenantContext::class)->runAs($tenant, function () {
            $this->assertGreaterThanOrEqual(7, DonationCategory::count());
            $this->assertTrue(DonationCategory::where('name', 'Zakat')->exists());
        });
    }

    public function test_starter_plan_does_not_unlock_online_donations_but_module_is_available(): void
    {
        // Starter grants module.donations; the route should be reachable.
        ['admin' => $admin] = $this->makeTenant('peace', 'starter');

        $this->actingAs($admin)->get('http://peace.localhost/donations')->assertOk();
    }

    public function test_recording_a_donation_generates_a_receipt_number(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant('peace');
        $category = DonationCategory::withoutTenant()->where('tenant_id', $tenant->id)->first();

        $this->actingAs($admin)
            ->post('http://peace.localhost/donations', [
                'donation_category_id' => $category->id,
                'donor_name' => 'Anwar',
                'amount' => '500.00',
                'method' => 'cash',
                'received_at' => now()->format('Y-m-d'),
            ])
            ->assertRedirect('http://peace.localhost/donations');

        $donation = Donation::withoutTenant()->where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($donation);
        $this->assertStringStartsWith('RCPT-', $donation->receipt_no);
    }

    public function test_receipt_endpoint_streams_a_pdf(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant('peace');

        $donation = app(TenantContext::class)->runAs($tenant, fn () => Donation::create([
            'donor_name' => 'Anwar', 'amount' => 750, 'method' => 'cash',
            'received_at' => now(), 'receipt_no' => 'RCPT-2026-00001',
        ]));

        $response = $this->actingAs($admin)->get("http://peace.localhost/donations/{$donation->id}/receipt");

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_a_revoked_donations_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant('peace');
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.donations', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/donations')->assertForbidden();
    }
}
