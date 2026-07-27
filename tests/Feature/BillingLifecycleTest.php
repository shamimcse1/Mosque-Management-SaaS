<?php

namespace Tests\Feature;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Billing\Services\SubscriptionLifecycle;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BillingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    protected function makeTenant(string $slug = 'peace'): Tenant
    {
        return app(TenantProvisioner::class)->provision(
            tenantData: ['name' => ucfirst($slug).' Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );
    }

    protected function invoiceCount(Tenant $tenant): int
    {
        return Invoice::withoutTenant()->where('tenant_id', $tenant->id)->count();
    }

    public function test_trial_nearing_expiry_gets_a_conversion_invoice(): void
    {
        $tenant = $this->makeTenant();
        $tenant->update(['trial_ends_at' => Carbon::parse('2026-08-01'), 'grace_ends_at' => Carbon::parse('2026-08-08')]);

        $count = app(SubscriptionLifecycle::class)
            ->generateDueInvoices(Carbon::parse('2026-07-28'), leadDays: 7); // within 7 days of trial end

        $this->assertSame(1, $count);
        $this->assertSame(1, $this->invoiceCount($tenant));
    }

    public function test_invoice_generation_is_idempotent(): void
    {
        $tenant = $this->makeTenant();
        $tenant->update(['trial_ends_at' => Carbon::parse('2026-08-01')]);
        $now = Carbon::parse('2026-07-28');

        app(SubscriptionLifecycle::class)->generateDueInvoices($now, 7);
        app(SubscriptionLifecycle::class)->generateDueInvoices($now, 7); // second run

        $this->assertSame(1, $this->invoiceCount($tenant)); // not doubled
    }

    public function test_trial_is_not_invoiced_when_far_from_expiry(): void
    {
        $tenant = $this->makeTenant();
        $tenant->update(['trial_ends_at' => Carbon::parse('2026-08-01')]);

        $count = app(SubscriptionLifecycle::class)
            ->generateDueInvoices(Carbon::parse('2026-07-10'), leadDays: 7); // 3+ weeks out

        $this->assertSame(0, $count);
        $this->assertSame(0, $this->invoiceCount($tenant));
    }

    public function test_trial_past_grace_without_payment_is_suspended(): void
    {
        $tenant = $this->makeTenant();
        $tenant->update([
            'trial_ends_at' => Carbon::parse('2026-08-01'),
            'grace_ends_at' => Carbon::parse('2026-08-08'),
        ]);

        $count = app(SubscriptionLifecycle::class)->suspendOverdue(Carbon::parse('2026-08-09'));

        $this->assertSame(1, $count);
        $this->assertSame(Tenant::STATUS_SUSPENDED, $tenant->fresh()->status);
    }

    public function test_trial_within_grace_is_not_suspended(): void
    {
        $tenant = $this->makeTenant();
        $tenant->update([
            'trial_ends_at' => Carbon::parse('2026-08-01'),
            'grace_ends_at' => Carbon::parse('2026-08-08'),
        ]);

        app(SubscriptionLifecycle::class)->suspendOverdue(Carbon::parse('2026-08-05')); // still in grace

        $this->assertSame(Tenant::STATUS_TRIAL, $tenant->fresh()->status);
    }

    public function test_active_subscription_nearing_end_gets_a_renewal_invoice(): void
    {
        $tenant = $this->makeTenant();
        $invoice = app(InvoiceService::class)->generateForSubscription($tenant->subscription);
        app(BillingService::class)->pay($invoice, 'manual'); // now active, ends_at ~ +30d

        $tenant = $tenant->fresh();
        $endsAt = $tenant->subscription->ends_at;

        $count = app(SubscriptionLifecycle::class)
            ->generateDueInvoices($endsAt->copy()->subDays(3), leadDays: 7); // within window

        $this->assertSame(1, $count);
        $this->assertSame(2, $this->invoiceCount($tenant)); // original + renewal
    }

    public function test_active_tenant_overdue_on_renewal_is_suspended(): void
    {
        $tenant = $this->makeTenant();
        $invoice = app(InvoiceService::class)->generateForSubscription($tenant->subscription);
        app(BillingService::class)->pay($invoice, 'manual');
        $tenant = $tenant->fresh();
        $endsAt = $tenant->subscription->ends_at;

        // A renewal invoice was raised but not paid…
        app(InvoiceService::class)->generateForSubscription($tenant->subscription);

        // …and the period has now lapsed.
        $count = app(SubscriptionLifecycle::class)->suspendOverdue($endsAt->copy()->addDay());

        $this->assertSame(1, $count);
        $this->assertSame(Tenant::STATUS_SUSPENDED, $tenant->fresh()->status);
    }

    public function test_command_runs_successfully(): void
    {
        $this->makeTenant();

        $this->artisan('billing:run-cycle')
            ->expectsOutputToContain('Billing cycle complete')
            ->assertExitCode(0);
    }
}
