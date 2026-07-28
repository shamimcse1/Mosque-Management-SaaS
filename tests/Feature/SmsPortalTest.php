<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmsPortalTest extends TestCase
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

    public function test_sms_portal_embeds_in_the_admin_shell_with_a_minted_token(): void
    {
        $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        $res = $this->actingAs($admin)->get('http://peace.localhost/sms/collect-fees');

        $res->assertOk()
            ->assertSee('Student Management System')          // admin sidebar group + page header
            ->assertSee('window.MM_EMBED = true', false)      // embed config injected
            ->assertSee('"collect-fees"', false)              // target view passed through
            ->assertSee('x-data="app()"', false);             // portal component embedded

        // A reusable web token was minted for the session admin.
        $this->assertDatabaseHas('personal_access_tokens', [
            'name' => 'sms-web', 'tokenable_id' => $admin->id,
        ]);
    }

    public function test_unknown_sms_view_falls_back_to_dashboard(): void
    {
        $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        $this->actingAs($admin)->get('http://peace.localhost/sms/bogus-view')
            ->assertOk()
            ->assertSee('"dashboard"', false);
    }

    public function test_sms_requires_authentication(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/sms/dashboard')->assertRedirect();
    }

    /** Create a tenant user with the given portal role and return it. */
    protected function actor(Tenant $tenant, string $role, string $email): User
    {
        $user = User::create([
            'tenant_id' => $tenant->id, 'name' => $role,
            'email' => $email, 'password' => bcrypt('password'),
        ]);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
        $user->assignRole($role);

        return $user;
    }

    public function test_admin_sees_expandable_children_in_the_sidebar(): void
    {
        $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        $this->actingAs($admin)->get('http://peace.localhost/sms/dashboard')
            ->assertOk()
            ->assertSee('/sms/collect-fees', false)   // child deep-link rendered
            ->assertSee('/sms/admissions', false);
    }

    public function test_teacher_sidebar_shows_their_own_screens_only(): void
    {
        $tenant = $this->makeTenant('peace');
        $teacher = $this->actor($tenant, 'Teacher', 'teacher@peace.test');

        $res = $this->actingAs($teacher)->get('http://peace.localhost/sms/dashboard');

        $res->assertOk()
            ->assertSee('Student Management System')
            ->assertSee('/sms/mark-attendance', false)   // teacher children rendered
            ->assertSee('/sms/grade', false)
            ->assertDontSee('/sms/collect-fees', false)  // admin-only children hidden
            ->assertDontSee('/sms/admissions', false);

        // Exactly one visible "Dashboard" item (the top-level one points at
        // /sms/dashboard; the SMS section must not repeat it). Ignore the
        // renderDashboard() function reference in the SPA markup.
        $content = $res->getContent();
        $this->assertSame(1, substr_count($content, 'Dashboard') - substr_count($content, 'renderDashboard'));
    }

    public function test_student_and_parent_get_their_portal_screens_in_the_sidebar(): void
    {
        $tenant = $this->makeTenant('peace');

        $student = $this->actor($tenant, 'Student', 'student@peace.test');
        $this->actingAs($student)->get('http://peace.localhost/sms/dashboard')
            ->assertOk()
            ->assertSee('window.MM_EMBED = true', false)
            ->assertSee('/sms/me-attendance', false)
            ->assertSee('/sms/me-results', false)
            ->assertDontSee('/sms/admissions', false);

        $parent = $this->actor($tenant, 'Parent', 'parent@peace.test');
        $this->actingAs($parent)->get('http://peace.localhost/sms/dashboard')
            ->assertOk()
            ->assertSee('/sms/children', false)
            ->assertDontSee('/sms/mark-attendance', false);
    }

    public function test_portal_roles_land_on_the_sms_dashboard_after_login(): void
    {
        $tenant = $this->makeTenant('peace');

        foreach (['Teacher' => 't@peace.test', 'Student' => 's@peace.test', 'Parent' => 'p@peace.test'] as $role => $email) {
            $this->actor($tenant, $role, $email);

            $this->post('http://localhost/login', ['email' => $email, 'password' => 'password'])
                ->assertRedirect('http://peace.localhost/sms/dashboard');

            auth()->logout();
        }

        // Staff (Mosque Admin) still land on the admin dashboard.
        $this->post('http://localhost/login', ['email' => 'admin@peace.test', 'password' => 'password'])
            ->assertRedirect('http://peace.localhost/dashboard');
    }

    public function test_user_without_education_access_is_forbidden(): void
    {
        $tenant = $this->makeTenant('peace');
        $member = $this->actor($tenant, 'Member', 'member@peace.test'); // no education perms

        $this->actingAs($member)->get('http://peace.localhost/sms/dashboard')->assertForbidden();
    }
}
