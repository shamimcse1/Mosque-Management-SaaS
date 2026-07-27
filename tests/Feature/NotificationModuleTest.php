<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Billing\Events\TenantSuspended;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Notification\Notifications\InvoiceGeneratedNotification;
use App\Modules\Notification\Notifications\TenantSuspendedNotification;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationModuleTest extends TestCase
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

    public function test_via_channels_respect_email_preference(): void
    {
        $note = new InvoiceGeneratedNotification(new Invoice());

        $optedIn = new User(['notification_prefs' => ['email' => true]]);
        $optedOut = new User(['notification_prefs' => ['email' => false]]);

        $this->assertSame(['database', 'mail'], $note->via($optedIn));
        $this->assertSame(['database'], $note->via($optedOut));
    }

    public function test_invoice_generation_notifies_admins_on_both_channels(): void
    {
        Notification::fake();
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        app(InvoiceService::class)->generateForSubscription($tenant->subscription);

        Notification::assertSentTo(
            $admin,
            InvoiceGeneratedNotification::class,
            fn ($n, $channels) => in_array('database', $channels) && in_array('mail', $channels)
        );
    }

    public function test_email_channel_skipped_when_admin_opts_out(): void
    {
        Notification::fake();
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $admin->update(['notification_prefs' => ['email' => false]]);

        app(InvoiceService::class)->generateForSubscription($tenant->subscription);

        Notification::assertSentTo(
            $admin,
            InvoiceGeneratedNotification::class,
            fn ($n, $channels) => $channels === ['database']
        );
    }

    public function test_invoice_generation_writes_an_in_app_notification(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        app(InvoiceService::class)->generateForSubscription($tenant->subscription);

        $note = $admin->fresh()->notifications()->first();
        $this->assertNotNull($note);
        $this->assertSame('invoice.generated', $note->data['type']);
    }

    public function test_suspension_notifies_admins(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        TenantSuspended::dispatch($tenant, 'overdue');

        $note = $admin->fresh()->notifications()->first();
        $this->assertNotNull($note);
        $this->assertSame('tenant.suspended', $note->data['type']);
    }

    public function test_admin_can_mark_a_notification_read(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        app(InvoiceService::class)->generateForSubscription($tenant->subscription);
        $note = $admin->notifications()->first();

        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->actingAs($admin)
            ->post("http://peace.localhost/notifications/{$note->id}/read")
            ->assertRedirect(); // redirects to the notification's target url

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }

    public function test_email_preference_can_be_toggled(): void
    {
        ['admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->put('http://peace.localhost/notifications/prefs', ['email' => '0'])
            ->assertRedirect();

        $this->assertFalse($admin->fresh()->wantsEmail());
    }

    public function test_notifications_page_loads(): void
    {
        ['admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->get('http://peace.localhost/notifications')
            ->assertOk()
            ->assertSee('Notifications');
    }
}
