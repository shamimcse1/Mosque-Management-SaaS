<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function platformAdmin(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@platform.test',
            'password' => Hash::make('password'), 'is_platform_admin' => true,
        ]);
    }

    public function test_header_shows_the_signed_in_admin_next_to_notifications(): void
    {
        $this->actingAs($this->platformAdmin())->get('/admin')
            ->assertOk()
            ->assertSee('Super Admin')
            ->assertSee(route('platform.notifications.index'))
            ->assertSee(route('platform.profile.edit'));
    }

    public function test_platform_admin_can_open_and_update_their_profile(): void
    {
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->get('/admin/profile')
            ->assertOk()
            ->assertSee('owner@platform.test');

        $this->actingAs($admin)->patch('/admin/profile', [
            'name' => 'Renamed Owner', 'email' => 'owner2@platform.test',
        ])->assertRedirect();

        $this->assertSame('Renamed Owner', $admin->fresh()->name);
    }

    public function test_platform_admin_can_open_their_notification_inbox(): void
    {
        $admin = $this->platformAdmin();
        $admin->notifications()->create([
            'id'   => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'platform.test',
            'data' => ['type' => 'platform.test', 'message' => 'Hello admin'],
        ]);

        $this->actingAs($admin)->get('/admin/notifications')
            ->assertOk()
            ->assertSee('Hello admin');
    }

    public function test_non_platform_user_cannot_reach_the_platform_account_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/profile')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/notifications')->assertForbidden();
    }
}
