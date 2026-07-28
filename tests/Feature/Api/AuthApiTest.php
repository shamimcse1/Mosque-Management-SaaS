<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    protected function makeTenant(string $slug): Tenant
    {
        return app(TenantProvisioner::class)->provision(
            tenantData: ['name' => ucfirst($slug).' Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );
    }

    public function test_login_issues_a_token_and_returns_the_user(): void
    {
        $this->makeTenant('peace');

        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@peace.test',
            'password' => 'password',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'admin@peace.test')
            ->assertJsonPath('data.user.roles.0', 'Mosque Admin');

        $this->assertNotEmpty($res->json('data.token'));
    }

    public function test_login_rejects_bad_credentials_with_the_error_envelope(): void
    {
        $this->makeTenant('peace');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@peace.test',
            'password' => 'wrong-password',
        ])->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'These credentials do not match our records.');
    }

    public function test_login_validation_uses_the_error_envelope(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['email', 'password']]);
    }

    public function test_me_returns_the_authenticated_user_and_resolves_their_tenant(): void
    {
        $tenant = $this->makeTenant('peace');
        $token = $this->tokenFor('admin@peace.test');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'admin@peace.test')
            ->assertJsonPath('data.tenant_id', $tenant->id);
    }

    public function test_protected_endpoint_requires_a_token(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $this->makeTenant('peace');
        $token = $this->tokenFor('admin@peace.test');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        // The token row is gone, so it can no longer authenticate future requests.
        // (Asserted at the DB layer: the auth guard caches the resolved user
        // within a single test process, unlike real per-request HTTP.)
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_suspended_workspace_cannot_log_in(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['status' => Tenant::STATUS_SUSPENDED]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@peace.test',
            'password' => 'password',
        ])->assertStatus(403)->assertJsonPath('success', false);
    }

    protected function tokenFor(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password',
        ])->json('data.token');
    }
}
