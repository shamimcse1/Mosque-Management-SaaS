<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Billing\Gateways\ManualGateway;
use App\Modules\Billing\Gateways\PaymentGatewayManager;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BillingModuleTest extends TestCase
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
            plan:       Plan::where('slug', 'professional')->first(), // 1500/mo
        );

        return ['tenant' => $tenant, 'admin' => User::where('email', "admin@{$slug}.test")->first()];
    }

    protected function platformAdmin(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@platform.test',
            'password' => Hash::make('password'), 'is_platform_admin' => true,
        ]);
    }

    public function test_coupon_discount_math(): void
    {
        $percent = new Coupon(['type' => 'percent', 'value' => 10, 'is_active' => true]);
        $fixed = new Coupon(['type' => 'fixed', 'value' => 500, 'is_active' => true]);

        $this->assertSame(150.0, $percent->discountFor(1500));
        $this->assertSame(500.0, $fixed->discountFor(1500));
        // Discount never exceeds the subtotal.
        $this->assertSame(300.0, (new Coupon(['type' => 'fixed', 'value' => 999, 'is_active' => true]))->discountFor(300));
    }

    public function test_coupon_redeemability_rules(): void
    {
        $this->assertFalse((new Coupon(['is_active' => false]))->isRedeemable());
        $this->assertFalse((new Coupon(['is_active' => true, 'expires_at' => Carbon::parse('2020-01-01')]))->isRedeemable());
        $this->assertFalse((new Coupon(['is_active' => true, 'max_redemptions' => 5, 'redeemed_count' => 5]))->isRedeemable());
        $this->assertTrue((new Coupon(['is_active' => true, 'max_redemptions' => 5, 'redeemed_count' => 4]))->isRedeemable());
    }

    public function test_invoice_is_generated_from_the_subscription(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();

        $invoice = app(InvoiceService::class)->generateForSubscription($tenant->subscription);

        $this->assertSame(1500.0, (float) $invoice->subtotal);
        $this->assertSame(0.0, (float) $invoice->discount);
        $this->assertSame(1500.0, (float) $invoice->total);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->status);
        $this->assertSame(1, $invoice->items()->count());
        $this->assertStringStartsWith('INV-', $invoice->number);
    }

    public function test_invoice_applies_a_coupon(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();
        $coupon = Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);

        $invoice = app(InvoiceService::class)->generateForSubscription($tenant->subscription, $coupon);

        $this->assertSame(150.0, (float) $invoice->discount);
        $this->assertSame(1350.0, (float) $invoice->total);
        $this->assertSame($coupon->id, $invoice->coupon_id);
    }

    public function test_paying_an_invoice_activates_the_subscription_and_burns_the_coupon(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();
        $coupon = Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $invoice = app(InvoiceService::class)->generateForSubscription($tenant->subscription, $coupon);

        ['payment' => $payment] = app(BillingService::class)->pay($invoice, 'manual');

        $this->assertTrue($payment->succeeded());
        $this->assertTrue($invoice->fresh()->isPaid());
        $this->assertSame('active', $tenant->subscription->fresh()->status);
        $this->assertSame(Tenant::STATUS_ACTIVE, $tenant->fresh()->status);
        $this->assertSame(1, $coupon->fresh()->redeemed_count);
    }

    public function test_gateway_manager_resolves_the_manual_driver(): void
    {
        $manager = app(PaymentGatewayManager::class);

        $this->assertInstanceOf(ManualGateway::class, $manager->driver('manual'));
        $this->assertArrayHasKey('manual', $manager->available());
    }

    public function test_tenant_can_pay_its_own_invoice_over_http(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $invoice = app(InvoiceService::class)->generateForSubscription($tenant->subscription);

        $this->actingAs($admin)
            ->post("http://peace.localhost/billing/{$invoice->id}/pay", ['gateway' => 'manual'])
            ->assertRedirect(route('billing.show', $invoice));

        $this->assertTrue($invoice->fresh()->isPaid());
    }

    public function test_invoices_are_isolated_per_tenant(): void
    {
        ['tenant' => $peace, 'admin' => $peaceAdmin] = $this->makeTenant('peace');
        ['tenant' => $noor] = $this->makeTenant('noor');

        $peaceInv = app(InvoiceService::class)->generateForSubscription($peace->subscription);
        $noorInv = app(InvoiceService::class)->generateForSubscription($noor->subscription);

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/billing')
            ->assertOk()
            ->assertSee($peaceInv->number)
            ->assertDontSee($noorInv->number);
    }

    public function test_platform_admin_can_mark_an_invoice_paid(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();
        $invoice = app(InvoiceService::class)->generateForSubscription($tenant->subscription);

        $this->actingAs($this->platformAdmin())
            ->post("/admin/invoices/{$invoice->id}/mark-paid")
            ->assertRedirect();

        $this->assertTrue($invoice->fresh()->isPaid());
    }
}
