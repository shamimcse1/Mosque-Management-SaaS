<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Profile lives inside a tenant workspace, so these tests run against the
     * tenant subdomain (mirrors how a user actually reaches the page).
     */
    protected string $host = 'http://peace.localhost';

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);

        $this->tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => 'peace'],
            adminData:  ['name' => 'Admin', 'email' => 'admin@peace.test', 'password' => 'password'],
        );
    }

    /** A user that belongs to the peace workspace. */
    protected function member(): User
    {
        return User::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_profile_page_is_displayed(): void
    {
        $user = $this->member();

        $this->actingAs($user)
            ->get("{$this->host}/profile")
            ->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = $this->member();

        $response = $this->actingAs($user)
            ->patch("{$this->host}/profile", [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect("{$this->host}/profile");

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = $this->member();

        $response = $this->actingAs($user)
            ->patch("{$this->host}/profile", [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect("{$this->host}/profile");

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = $this->member();

        $response = $this->actingAs($user)
            ->delete("{$this->host}/profile", [
                'password' => 'password',
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect($this->host);

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = $this->member();

        $response = $this->actingAs($user)
            ->from("{$this->host}/profile")
            ->delete("{$this->host}/profile", [
                'password' => 'wrong-password',
            ]);

        $response->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect("{$this->host}/profile");

        $this->assertNotNull($user->fresh());
    }
}
