<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Student;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StudentApiTest extends TestCase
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

    protected function token(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password'])
            ->json('data.token');
    }

    /** A user in $tenant with the given role name and a fresh token. */
    protected function userWithRole(Tenant $tenant, string $role, string $email): string
    {
        $user = User::create(['tenant_id' => $tenant->id, 'name' => $role, 'email' => $email, 'password' => bcrypt('password')]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
        $user->assignRole($role);

        return $this->token($email);
    }

    public function test_admin_can_create_and_fetch_a_student(): void
    {
        $this->makeTenant('peace');
        $token = $this->token('admin@peace.test');

        $create = $this->withToken($token)->postJson('/api/v1/students', [
            'name' => 'Yusuf Islam',
            'registration_no' => 'REG-001',
            'gender' => 'male',
            'email' => 'yusuf@example.test',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Student created successfully.')
            ->assertJsonPath('data.name', 'Yusuf Islam')
            ->assertJsonPath('data.registration_no', 'REG-001');

        $id = $create->json('data.id');

        $this->withToken($token)->getJson("/api/v1/students/{$id}")
            ->assertOk()
            ->assertJsonPath('data.email', 'yusuf@example.test');
    }

    public function test_validation_errors_use_the_envelope(): void
    {
        $this->makeTenant('peace');
        $token = $this->token('admin@peace.test');

        $this->withToken($token)->postJson('/api/v1/students', ['gender' => 'martian'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['name', 'gender']]);
    }

    public function test_registration_no_is_unique_per_tenant(): void
    {
        $this->makeTenant('peace');
        $token = $this->token('admin@peace.test');

        $this->withToken($token)->postJson('/api/v1/students', ['name' => 'A', 'registration_no' => 'DUP'])->assertStatus(201);
        $this->withToken($token)->postJson('/api/v1/students', ['name' => 'B', 'registration_no' => 'DUP'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['registration_no']]);
    }

    public function test_index_searches_and_filters(): void
    {
        $tenant = $this->makeTenant('peace');
        $token = $this->token('admin@peace.test');
        app(TenantContext::class)->runAs($tenant, function () {
            $class = EducationClass::create(['name' => 'Hifz A', 'status' => 'active']);
            Student::create(['name' => 'Aisha', 'education_class_id' => $class->id, 'status' => 'active']);
            Student::create(['name' => 'Bilal', 'status' => 'inactive']);
        });

        $this->withToken($token)->getJson('/api/v1/students?q=Aish')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Aisha');

        $this->withToken($token)->getJson('/api/v1/students?status=inactive')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Bilal');
    }

    public function test_archive_sets_status_without_deleting(): void
    {
        $tenant = $this->makeTenant('peace');
        $token = $this->token('admin@peace.test');
        $student = app(TenantContext::class)->runAs($tenant, fn () => Student::create(['name' => 'Zaid', 'status' => 'active']));

        $this->withToken($token)->postJson("/api/v1/students/{$student->id}/archive")
            ->assertOk()->assertJsonPath('data.status', 'archived');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'status' => 'archived']);
    }

    public function test_teacher_can_view_but_not_create_students(): void
    {
        $tenant = $this->makeTenant('peace');
        $token = $this->userWithRole($tenant, 'Teacher', 'teacher@peace.test');

        $this->withToken($token)->getJson('/api/v1/students')->assertOk();
        $this->withToken($token)->postJson('/api/v1/students', ['name' => 'X'])->assertStatus(403);
    }

    public function test_students_are_isolated_across_tenants_including_route_binding(): void
    {
        $peace = $this->makeTenant('peace');
        $noor = $this->makeTenant('noor');
        $peaceToken = $this->token('admin@peace.test');

        // A student that belongs to noor.
        $noorStudent = app(TenantContext::class)->runAs($noor, fn () => Student::create(['name' => 'Noor Kid', 'status' => 'active']));

        // peace admin must NOT be able to resolve noor's student by id (no leak
        // through implicit route-model binding).
        $this->withToken($peaceToken)->getJson("/api/v1/students/{$noorStudent->id}")
            ->assertStatus(404);

        // And it must not appear in peace's listing.
        $this->withToken($peaceToken)->getJson('/api/v1/students')
            ->assertOk()->assertJsonMissing(['name' => 'Noor Kid']);
    }

    public function test_guardian_can_be_linked_to_a_student(): void
    {
        $tenant = $this->makeTenant('peace');
        $token = $this->token('admin@peace.test');
        $student = app(TenantContext::class)->runAs($tenant, fn () => Student::create(['name' => 'Sara', 'status' => 'active']));

        $this->withToken($token)->postJson("/api/v1/students/{$student->id}/guardians", [
            'name' => 'Mr Rahman', 'relationship' => 'father', 'phone' => '0170000000', 'is_primary' => true,
        ])->assertOk()->assertJsonPath('data.0.name', 'Mr Rahman');

        $this->assertDatabaseHas('guardians', ['name' => 'Mr Rahman', 'tenant_id' => $tenant->id]);
        $this->assertSame(1, $student->guardians()->count());
    }
}
