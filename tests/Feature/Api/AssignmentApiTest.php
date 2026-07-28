<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Education\Models\Assignment;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Student;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AssignmentApiTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected string $token;
    protected EducationClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
        $this->tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => 'peace'],
            adminData:  ['name' => 'Admin', 'email' => 'admin@peace.test', 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );
        $this->token = $this->login('admin@peace.test');
        $this->class = app(TenantContext::class)->runAs($this->tenant, fn () => EducationClass::create(['name' => 'Grade 5', 'status' => 'active']));
    }

    protected function login(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password'])->json('data.token');
    }

    /**
     * Authenticate the next request as the given bearer token. Guards are
     * flushed first so Sanctum re-resolves the token — otherwise the guard
     * caches the first-authenticated user across requests within one test
     * process (a test-only artifact; real HTTP resolves per request).
     */
    protected function as(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    protected function api(): self
    {
        return $this->as($this->token);
    }

    public function test_teacher_can_create_an_assignment(): void
    {
        $res = $this->api()->postJson('/api/v1/assignments', [
            'education_class_id' => $this->class->id,
            'title' => 'Essay on Ramadan',
            'description' => 'Two pages.',
            'total_marks' => 20,
            'due_at' => '2026-08-01 23:59',
        ]);

        $res->assertStatus(201)->assertJsonPath('data.title', 'Essay on Ramadan');
        $this->assertDatabaseHas('assignments', ['title' => 'Essay on Ramadan', 'tenant_id' => $this->tenant->id]);
    }

    public function test_full_flow_student_submits_and_teacher_grades(): void
    {
        // A student linked to a login account (Student role).
        $studentUser = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Pupil', 'email' => 'pupil@peace.test', 'password' => bcrypt('password')]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
        $studentUser->assignRole('Student');

        $student = app(TenantContext::class)->runAs($this->tenant, fn () => Student::create([
            'name' => 'Pupil', 'status' => 'active', 'user_id' => $studentUser->id,
        ]));

        $assignmentId = $this->api()->postJson('/api/v1/assignments', [
            'education_class_id' => $this->class->id, 'title' => 'Homework', 'total_marks' => 10,
        ])->json('data.id');

        // Student submits.
        $studentToken = $this->login('pupil@peace.test');
        $this->as($studentToken)->postJson("/api/v1/assignments/{$assignmentId}/submit", [
            'content' => 'My answer',
        ])->assertOk()->assertJsonPath('data.status', 'submitted');

        $this->assertDatabaseHas('assignment_submissions', ['assignment_id' => $assignmentId, 'student_id' => $student->id, 'status' => 'submitted']);

        // Teacher (admin) lists + grades.
        $submissionId = $this->api()->getJson("/api/v1/assignments/{$assignmentId}/submissions")
            ->assertOk()->json('data.0.id');

        $this->api()->postJson("/api/v1/submissions/{$submissionId}/grade", ['marks' => 9, 'feedback' => 'Great'])
            ->assertOk()->assertJsonPath('data.status', 'graded')->assertJsonPath('data.marks', '9.00');
    }

    public function test_student_submission_with_file_upload(): void
    {
        Storage::fake('public');
        $studentUser = User::create(['tenant_id' => $this->tenant->id, 'name' => 'P', 'email' => 'p2@peace.test', 'password' => bcrypt('password')]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
        $studentUser->assignRole('Student');
        app(TenantContext::class)->runAs($this->tenant, fn () => Student::create(['name' => 'P', 'status' => 'active', 'user_id' => $studentUser->id]));

        $assignmentId = $this->api()->postJson('/api/v1/assignments', ['education_class_id' => $this->class->id, 'title' => 'HW'])->json('data.id');

        $token = $this->login('p2@peace.test');
        $this->as($token)->postJson("/api/v1/assignments/{$assignmentId}/submit", [
            'attachment' => UploadedFile::fake()->create('answer.pdf', 100, 'application/pdf'),
        ])->assertOk()->assertJsonPath('data.status', 'submitted');
    }

    public function test_submission_requires_content_or_file(): void
    {
        $studentUser = User::create(['tenant_id' => $this->tenant->id, 'name' => 'P', 'email' => 'p3@peace.test', 'password' => bcrypt('password')]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
        $studentUser->assignRole('Student');
        app(TenantContext::class)->runAs($this->tenant, fn () => Student::create(['name' => 'P', 'status' => 'active', 'user_id' => $studentUser->id]));

        $assignmentId = $this->api()->postJson('/api/v1/assignments', ['education_class_id' => $this->class->id, 'title' => 'HW'])->json('data.id');

        $token = $this->login('p3@peace.test');
        $this->as($token)->postJson("/api/v1/assignments/{$assignmentId}/submit", [])
            ->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_student_cannot_create_assignments(): void
    {
        $studentUser = User::create(['tenant_id' => $this->tenant->id, 'name' => 'P', 'email' => 'p4@peace.test', 'password' => bcrypt('password')]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
        $studentUser->assignRole('Student');
        $token = $this->login('p4@peace.test');

        $this->as($token)->postJson('/api/v1/assignments', ['education_class_id' => $this->class->id, 'title' => 'X'])
            ->assertStatus(403);
    }
}
