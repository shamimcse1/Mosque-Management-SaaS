<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Member\Models\Family;
use App\Modules\Member\Models\Member;
use App\Modules\Staff\Models\Staff;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\Money;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MissingFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
        $this->tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => 'peace'],
            adminData:  ['name' => 'Admin', 'email' => 'admin@peace.test', 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );
        $this->admin = User::where('email', 'admin@peace.test')->first();
    }

    protected function as()
    {
        return $this->actingAs($this->admin);
    }

    // --- Currency ---
    public function test_money_helper_uses_tenant_currency(): void
    {
        app(TenantContext::class)->runAs($this->tenant, function () {
            $this->tenant->update(['currency' => 'USD']);
            $this->assertStringContainsString('$', Money::format(1500));
            $this->assertSame('£1,000.00', Money::format(1000, 'GBP'));
        });
    }

    // --- Audit log ---
    public function test_model_changes_are_audited(): void
    {
        app(TenantContext::class)->runAs($this->tenant, function () {
            Member::create(['name' => 'Audited Member', 'status' => 'active']);
            $log = AuditLog::where('subject_type', 'Member')->where('action', 'created')->first();
            $this->assertNotNull($log);
            $this->assertSame('Audited Member', $log->subject_label);
        });
    }

    // --- Settings ---
    public function test_admin_can_update_general_settings(): void
    {
        $this->as()->put('http://peace.localhost/settings', [
            'timezone' => 'Asia/Riyadh', 'currency' => 'USD', 'locale' => 'ar', 'date_format' => 'Y-m-d',
        ])->assertRedirect(route('settings.general'));

        $this->assertSame('USD', $this->tenant->fresh()->currency);
    }

    // --- Roles UI ---
    public function test_admin_can_create_a_role_with_permissions(): void
    {
        $this->as()->post('http://peace.localhost/roles', [
            'name' => 'Volunteer Coordinator', 'permissions' => ['members.view', 'events.manage'],
        ])->assertRedirect(route('access.roles.index'));

        $role = Role::where('team_id', $this->tenant->id)->where('name', 'Volunteer Coordinator')->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->hasPermissionTo('events.manage'));
    }

    // --- Users UI ---
    public function test_admin_can_add_a_user_with_a_role(): void
    {
        $this->as()->post('http://peace.localhost/users', [
            'name' => 'Imam Sahib', 'email' => 'imam@peace.test', 'password' => 'secret123', 'role' => 'Imam',
        ])->assertRedirect(route('access.users.index'));

        $user = User::where('email', 'imam@peace.test')->first();
        $this->assertSame($this->tenant->id, $user->tenant_id);
    }

    // --- Families ---
    public function test_admin_can_create_a_family(): void
    {
        $this->as()->post('http://peace.localhost/members-families', ['name' => 'Rahman Family', 'head_name' => 'Abdul'])
            ->assertRedirect(route('members.families.index'));
        $this->assertSame(1, Family::withoutTenant()->where('tenant_id', $this->tenant->id)->count());
    }

    // --- Staff attendance ---
    public function test_staff_attendance_can_be_marked(): void
    {
        $staff = app(TenantContext::class)->runAs($this->tenant, fn () => Staff::create(['name' => 'Imam', 'status' => 'active']));

        $this->as()->post("http://peace.localhost/staff/{$staff->id}/attendance", ['date' => '2026-07-01', 'status' => 'present'])
            ->assertRedirect();
        $this->assertSame(1, $staff->attendances()->count());
    }

    // --- Reports (CSV) ---
    public function test_report_exports_csv(): void
    {
        app(TenantContext::class)->runAs($this->tenant, fn () => Member::create(['name' => 'CsvMember', 'status' => 'active']));

        $res = $this->as()->get('http://peace.localhost/reports/members?export=csv');
        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('content-type'));
        $this->assertStringContainsString('CsvMember', $res->streamedContent());
    }

    // --- Member CSV import ---
    public function test_members_can_be_imported_from_csv(): void
    {
        $csv = "name,phone,membership_no\nAlpha One,0170,M-1\nBeta Two,0171,M-2\n";
        $file = UploadedFile::fake()->createWithContent('members.csv', $csv);

        $this->as()->post('http://peace.localhost/members-import', ['file' => $file])->assertRedirect(route('members.index'));

        $this->assertSame(2, Member::withoutTenant()->where('tenant_id', $this->tenant->id)->count());
    }

    // --- Member ID card (QR) ---
    public function test_member_id_card_renders_with_qr(): void
    {
        $member = app(TenantContext::class)->runAs($this->tenant, fn () => Member::create(['name' => 'Yusuf', 'membership_no' => 'M-9', 'status' => 'active']));

        $this->as()->get("http://peace.localhost/members/{$member->id}/id-card")
            ->assertOk()->assertSee('<svg', false)->assertSee('M-9');
    }

    // --- Invoice PDF ---
    public function test_invoice_pdf_streams(): void
    {
        $invoice = app(InvoiceService::class)->generateForSubscription($this->tenant->subscription);

        $res = $this->as()->get("http://peace.localhost/billing/{$invoice->id}/pdf");
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    // --- Zakat calculator ---
    public function test_zakat_calculator_loads(): void
    {
        $this->as()->get('http://peace.localhost/donations/zakat-calculator')->assertOk()->assertSee('Zakat');
    }

    // --- Two-factor authentication ---
    public function test_two_factor_can_be_enabled_and_confirmed(): void
    {
        $g = app(Google2FA::class);
        $secret = $g->generateSecretKey();

        $this->admin->forceFill(['two_factor_secret' => $secret])->save();
        $this->as()->post('http://peace.localhost/two-factor/confirm', ['code' => $g->getCurrentOtp($secret)])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->admin->fresh()->twoFactorEnabled());
    }

    public function test_login_defers_to_the_two_factor_challenge_then_completes(): void
    {
        $g = app(Google2FA::class);
        $secret = $g->generateSecretKey();
        $this->admin->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

        // Password auth alone no longer completes the login.
        $this->post('http://localhost/login', ['email' => 'admin@peace.test', 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        // A valid code finishes it and lands on the workspace.
        $this->post('http://peace.localhost/two-factor-challenge', ['code' => $g->getCurrentOtp($secret)])
            ->assertRedirect('http://peace.localhost/dashboard');
        $this->assertAuthenticated();
    }

    public function test_two_factor_challenge_rejects_a_bad_code(): void
    {
        $g = app(Google2FA::class);
        $secret = $g->generateSecretKey();
        $this->admin->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

        $this->post('http://localhost/login', ['email' => 'admin@peace.test', 'password' => 'password']);
        $this->post('http://peace.localhost/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }
}
