<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Donation\Models\Donation;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Models\Income;
use App\Modules\Finance\Models\IncomeCategory;
use App\Modules\Finance\Services\ProfitLossReport;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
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

    public function test_default_finance_categories_are_seeded(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();

        app(TenantContext::class)->runAs($tenant, function () {
            $this->assertTrue(IncomeCategory::where('name', 'Rent Income')->exists());
            $this->assertTrue(ExpenseCategory::where('name', 'Salaries')->exists());
        });
    }

    public function test_profit_and_loss_folds_in_donations(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();

        $report = app(TenantContext::class)->runAs($tenant, function () {
            $when = Carbon::parse('2026-03-15');

            Donation::create(['donor_name' => 'A', 'amount' => 1000, 'method' => 'cash', 'received_at' => $when]);
            Donation::create(['donor_name' => 'B', 'amount' => 500, 'method' => 'cash', 'received_at' => $when]);
            Income::create(['source' => 'Rent', 'amount' => 2000, 'method' => 'bank', 'received_at' => $when]);
            Expense::create(['payee' => 'Utility', 'amount' => 800, 'method' => 'cash', 'spent_at' => $when]);

            return app(ProfitLossReport::class)->build(
                Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31')
            );
        });

        $this->assertSame(1500.0, $report['income_lines']['Donations']);   // donations folded in
        $this->assertSame(3500.0, $report['income_total']);                // 1500 donations + 2000 income
        $this->assertSame(800.0, $report['expense_total']);
        $this->assertSame(2700.0, $report['net']);                         // 3500 - 800
    }

    public function test_report_excludes_out_of_range_records(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();

        $report = app(TenantContext::class)->runAs($tenant, function () {
            Income::create(['source' => 'In range', 'amount' => 100, 'method' => 'cash', 'received_at' => Carbon::parse('2026-03-10')]);
            Income::create(['source' => 'Out of range', 'amount' => 999, 'method' => 'cash', 'received_at' => Carbon::parse('2026-06-10')]);

            return app(ProfitLossReport::class)->build(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31'));
        });

        $this->assertSame(100.0, $report['income_total']);
    }

    public function test_admin_can_record_income_and_expense(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $incCat = app(TenantContext::class)->runAs($tenant, fn () => IncomeCategory::first());

        $this->actingAs($admin)
            ->post('http://peace.localhost/finance/incomes', [
                'income_category_id' => $incCat->id, 'source' => 'Test', 'amount' => '300',
                'method' => 'cash', 'received_at' => now()->format('Y-m-d'),
            ])
            ->assertRedirect('http://peace.localhost/finance/incomes');

        $this->assertSame(1, Income::withoutTenant()->where('tenant_id', $tenant->id)->count());
    }

    public function test_profit_loss_pdf_streams(): void
    {
        ['admin' => $admin] = $this->makeTenant();

        $response = $this->actingAs($admin)->get('http://peace.localhost/finance/report/pdf');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_revoked_finance_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.finance', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/finance/report')->assertForbidden();
    }
}
