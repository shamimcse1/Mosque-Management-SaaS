<?php

namespace Tests\Feature\Api;

use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\Subject;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicApiTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
        $this->tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => 'peace'],
            adminData:  ['name' => 'Admin', 'email' => 'admin@peace.test', 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );
        $this->token = $this->postJson('/api/v1/auth/login', ['email' => 'admin@peace.test', 'password' => 'password'])->json('data.token');
    }

    protected function api(): self
    {
        return $this->withToken($this->token);
    }

    public function test_admin_can_create_a_class_with_year_and_capacity(): void
    {
        $res = $this->api()->postJson('/api/v1/classes', [
            'name' => 'Grade 10', 'academic_year' => '2026', 'capacity' => 40,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.name', 'Grade 10')
            ->assertJsonPath('data.academic_year', '2026')
            ->assertJsonPath('data.capacity', 40);
    }

    public function test_sections_belong_to_a_class(): void
    {
        $class = app(TenantContext::class)->runAs($this->tenant, fn () => EducationClass::create(['name' => 'Grade 10', 'status' => 'active']));

        $this->api()->postJson("/api/v1/classes/{$class->id}/sections", ['name' => 'A', 'capacity' => 20])
            ->assertStatus(201)->assertJsonPath('data.name', 'A');

        $this->api()->getJson("/api/v1/classes/{$class->id}/sections")
            ->assertOk()->assertJsonPath('data.0.name', 'A');
    }

    public function test_subjects_can_be_synced_to_a_class(): void
    {
        [$class, $math, $sci] = app(TenantContext::class)->runAs($this->tenant, fn () => [
            EducationClass::create(['name' => 'Grade 10', 'status' => 'active']),
            Subject::create(['name' => 'Math', 'code' => 'MATH']),
            Subject::create(['name' => 'Science', 'code' => 'SCI']),
        ]);

        $this->api()->putJson("/api/v1/classes/{$class->id}/subjects", ['subject_ids' => [$math->id, $sci->id]])
            ->assertOk()->assertJsonCount(2, 'data.subjects');

        $this->assertDatabaseHas('class_subject', ['education_class_id' => $class->id, 'subject_id' => $math->id, 'tenant_id' => $this->tenant->id]);
    }

    public function test_enrolling_a_student_syncs_the_denormalized_class(): void
    {
        [$class, $student] = app(TenantContext::class)->runAs($this->tenant, fn () => [
            EducationClass::create(['name' => 'Grade 10', 'status' => 'active', 'academic_year' => '2026']),
            Student::create(['name' => 'Kamal', 'status' => 'active']),
        ]);

        $this->api()->postJson("/api/v1/classes/{$class->id}/students", [
            'student_id' => $student->id, 'roll_no' => '10',
        ])->assertOk()->assertJsonPath('data.roll_no', '10')->assertJsonPath('data.session', '2026');

        $this->assertDatabaseHas('class_students', ['student_id' => $student->id, 'education_class_id' => $class->id]);
        // Denormalized current class kept in sync for the web module.
        $this->assertSame($class->id, $student->fresh()->education_class_id);

        // Roster reflects it.
        $this->api()->getJson("/api/v1/classes/{$class->id}/students")
            ->assertOk()->assertJsonPath('data.0.student_id', $student->id);
    }

    public function test_enroll_is_idempotent_per_class(): void
    {
        [$class, $student] = app(TenantContext::class)->runAs($this->tenant, fn () => [
            EducationClass::create(['name' => 'G', 'status' => 'active']),
            Student::create(['name' => 'Kamal', 'status' => 'active']),
        ]);

        $this->api()->postJson("/api/v1/classes/{$class->id}/students", ['student_id' => $student->id, 'roll_no' => '1']);
        $this->api()->postJson("/api/v1/classes/{$class->id}/students", ['student_id' => $student->id, 'roll_no' => '2'])->assertOk();

        $this->assertSame(1, \App\Modules\Education\Models\Enrollment::where('education_class_id', $class->id)->where('student_id', $student->id)->count());
    }

    public function test_teacher_can_be_assigned_a_subject(): void
    {
        $teacherId = $this->api()->postJson('/api/v1/teachers', ['name' => 'Ustadh Ali', 'qualification' => 'MA Arabic'])->json('data.id');
        $subject = app(TenantContext::class)->runAs($this->tenant, fn () => Subject::create(['name' => 'Arabic', 'code' => 'AR']));

        $this->api()->postJson("/api/v1/teachers/{$teacherId}/subjects", ['subject_id' => $subject->id])
            ->assertOk()->assertJsonPath('data.subjects.0.name', 'Arabic');

        $this->assertDatabaseHas('teacher_subject', ['teacher_id' => $teacherId, 'subject_id' => $subject->id, 'tenant_id' => $this->tenant->id]);
    }

    public function test_academic_structure_is_tenant_isolated(): void
    {
        $noor = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Noor', 'slug' => 'noor'],
            adminData:  ['name' => 'A', 'email' => 'admin@noor.test', 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );
        $noorClass = app(TenantContext::class)->runAs($noor, fn () => EducationClass::create(['name' => 'Noor Class', 'status' => 'active']));

        // peace admin cannot see or fetch noor's class.
        $this->api()->getJson("/api/v1/classes/{$noorClass->id}")->assertStatus(404);
    }

    public function test_view_only_role_cannot_mutate(): void
    {
        // The admin can read; a Teacher (view) cannot create classes.
        $user = \App\Models\User::create(['tenant_id' => $this->tenant->id, 'name' => 'T', 'email' => 't@peace.test', 'password' => bcrypt('password')]);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
        $user->assignRole('Teacher');
        $tToken = $this->postJson('/api/v1/auth/login', ['email' => 't@peace.test', 'password' => 'password'])->json('data.token');

        $this->withToken($tToken)->getJson('/api/v1/classes')->assertOk();
        $this->withToken($tToken)->postJson('/api/v1/classes', ['name' => 'X'])->assertStatus(403);
    }
}
