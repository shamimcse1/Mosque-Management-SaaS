<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Announcement\Models\Announcement;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Notification\Notifications\AnnouncementNotification;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AnnouncementModuleTest extends TestCase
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

    public function test_admin_can_create_a_draft_without_notifying(): void
    {
        Notification::fake();
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->post('http://peace.localhost/announcements', [
                'title' => 'Notice', 'body' => 'Body text', 'type' => 'general',
            ])
            ->assertRedirect(route('announcements.index'));

        $this->assertSame(1, Announcement::withoutTenant()->where('tenant_id', $tenant->id)->count());
        Notification::assertNothingSent();
    }

    public function test_publishing_with_notify_sends_notifications(): void
    {
        Notification::fake();
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $announcement = app(TenantContext::class)->runAs($tenant, fn () => Announcement::create([
            'title' => 'Jummah change', 'body' => 'New time', 'type' => 'friday', 'is_published' => false,
        ]));

        $this->actingAs($admin)
            ->post("http://peace.localhost/announcements/{$announcement->id}/publish", ['notify' => '1'])
            ->assertRedirect();

        $this->assertTrue($announcement->fresh()->is_published);
        Notification::assertSentTo($admin, AnnouncementNotification::class);
    }

    public function test_create_published_with_notify_blasts_immediately(): void
    {
        Notification::fake();
        ['admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)->post('http://peace.localhost/announcements', [
            'title' => 'Emergency', 'body' => 'Closed today', 'type' => 'emergency',
            'is_published' => '1', 'notify' => '1',
        ])->assertRedirect();

        Notification::assertSentTo($admin, AnnouncementNotification::class);
    }

    public function test_announcements_are_isolated_per_tenant(): void
    {
        ['admin' => $peaceAdmin] = $this->makeTenant('peace');
        ['tenant' => $noor] = $this->makeTenant('noor');
        app(TenantContext::class)->runAs($noor, fn () => Announcement::create([
            'title' => 'Noor Notice', 'body' => 'x', 'type' => 'general', 'is_published' => true, 'published_at' => now(),
        ]));

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/announcements')
            ->assertOk()
            ->assertDontSee('Noor Notice');
    }

    public function test_revoked_announcements_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.announcements', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/announcements')->assertForbidden();
    }
}
