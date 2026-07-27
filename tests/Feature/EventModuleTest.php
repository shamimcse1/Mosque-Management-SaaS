<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Event\Models\Event;
use App\Modules\Member\Models\Member;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventModuleTest extends TestCase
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

    protected function makeEvent(Tenant $tenant, array $attrs = []): Event
    {
        return app(TenantContext::class)->runAs($tenant, fn () => Event::create($attrs + [
            'title' => 'Lecture', 'type' => 'lecture', 'status' => 'published',
            'starts_at' => now()->addWeek(),
        ]));
    }

    public function test_admin_can_create_an_event(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->post('http://peace.localhost/events', [
                'title' => 'Eid Prayer', 'type' => 'eid', 'status' => 'published',
                'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $this->assertSame(1, Event::withoutTenant()->where('tenant_id', $tenant->id)->count());
    }

    public function test_registration_is_capacity_limited(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $event = $this->makeEvent($tenant, ['capacity' => 1]);

        // First registration fills the single seat.
        $this->actingAs($admin)
            ->post("http://peace.localhost/events/{$event->id}/registrations", ['name' => 'Guest A'])
            ->assertRedirect();

        // Second is rejected.
        $this->actingAs($admin)
            ->post("http://peace.localhost/events/{$event->id}/registrations", ['name' => 'Guest B'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, $event->registrations()->count());
    }

    public function test_member_registration_inherits_the_member_name(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $event = $this->makeEvent($tenant);
        $member = app(TenantContext::class)->runAs($tenant, fn () => Member::create(['name' => 'Yusuf', 'status' => 'active']));

        $this->actingAs($admin)
            ->post("http://peace.localhost/events/{$event->id}/registrations", ['member_id' => $member->id])
            ->assertRedirect();

        $this->assertSame('Yusuf', $event->registrations()->first()->name);
    }

    public function test_attendance_can_be_toggled(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $event = $this->makeEvent($tenant);
        $reg = app(TenantContext::class)->runAs($tenant, fn () => $event->registrations()->create(['name' => 'Guest']));

        $this->assertFalse($reg->fresh()->attended); // DB default applied

        $this->actingAs($admin)
            ->post("http://peace.localhost/events/{$event->id}/registrations/{$reg->id}/attendance")
            ->assertRedirect();

        $this->assertTrue($reg->fresh()->attended);
    }

    public function test_events_are_isolated_per_tenant(): void
    {
        ['admin' => $peaceAdmin] = $this->makeTenant('peace');
        ['tenant' => $noor] = $this->makeTenant('noor');
        $this->makeEvent($noor, ['title' => 'Noor Only Event']);

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/events')
            ->assertOk()
            ->assertDontSee('Noor Only Event');
    }

    public function test_revoked_events_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.events', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/events')->assertForbidden();
    }
}
