<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Nikah\Models\NikahRecord;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NikahModuleTest extends TestCase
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

    protected function makeNikah(Tenant $tenant): NikahRecord
    {
        return app(TenantContext::class)->runAs($tenant, fn () => NikahRecord::create([
            'groom_name' => 'Omar', 'bride_name' => 'Khadija',
            'nikah_date' => '2026-06-01', 'status' => 'registered', 'certificate_no' => 'NIK-2026-00001',
        ]));
    }

    public function test_creating_a_nikah_generates_a_certificate_number(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->post('http://peace.localhost/nikah', [
                'groom_name' => 'Omar Faruk', 'bride_name' => 'Khadija Akter',
                'nikah_date' => '2026-06-01', 'status' => 'registered',
            ])
            ->assertRedirect();

        $record = NikahRecord::withoutTenant()->where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($record);
        $this->assertStringStartsWith('NIK-', $record->certificate_no);
    }

    public function test_witness_can_be_added(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $nikah = $this->makeNikah($tenant);

        $this->actingAs($admin)
            ->post("http://peace.localhost/nikah/{$nikah->id}/witnesses", ['name' => 'Rafiq', 'side' => 'groom'])
            ->assertRedirect();

        $this->assertSame(1, $nikah->witnesses()->count());
    }

    public function test_certificate_endpoint_downloads_a_pdf(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $nikah = $this->makeNikah($tenant);

        $response = $this->actingAs($admin)->get("http://peace.localhost/nikah/{$nikah->id}/certificate");

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString("nikah-certificate-{$nikah->certificate_no}.pdf", (string) $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_bangla_date_helper_renders_the_gregorian_date_in_bengali(): void
    {
        if (! extension_loaded('intl')) {
            $this->markTestSkipped('ext-intl is required for Bangla date formatting.');
        }

        $formatted = \App\Support\BanglaDate::format(\Illuminate\Support\Carbon::parse('2026-06-01'), 'Asia/Dhaka');

        // Bengali numerals for the year 2026.
        $this->assertStringContainsString('২০২৬', $formatted);
    }

    public function test_nikah_records_are_isolated_per_tenant(): void
    {
        ['admin' => $peaceAdmin] = $this->makeTenant('peace');
        ['tenant' => $noor] = $this->makeTenant('noor');
        app(TenantContext::class)->runAs($noor, fn () => NikahRecord::create([
            'groom_name' => 'NoorGroom', 'bride_name' => 'NoorBride', 'nikah_date' => '2026-06-01', 'status' => 'registered',
        ]));

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/nikah')
            ->assertOk()
            ->assertDontSee('NoorGroom');
    }

    public function test_revoked_nikah_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.nikah', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/nikah')->assertForbidden();
    }
}
