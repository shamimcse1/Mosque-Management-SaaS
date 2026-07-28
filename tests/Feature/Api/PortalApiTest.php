<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Education\Models\Attendance;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Guardian;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\StudentFee;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PortalApiTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected string $adminToken;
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
        $this->adminToken = $this->login('admin@peace.test');
        $this->class = app(TenantContext::class)->runAs($this->tenant, fn () => EducationClass::create(['name' => 'Grade 3', 'status' => 'active']));
    }

    protected function login(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password'])->json('data.token');
    }

    protected function as(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    /** Create a user with a role and return [user, token]. */
    protected function actor(string $email, string $role): array
    {
        $user = User::create(['tenant_id' => $this->tenant->id, 'name' => $role, 'email' => $email, 'password' => bcrypt('password')]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
        $user->assignRole($role);

        return [$user, $this->login($email)];
    }

    protected function makeStudentUser(string $email): array
    {
        [$user, $token] = $this->actor($email, 'Student');
        $student = app(TenantContext::class)->runAs($this->tenant, fn () => Student::create([
            'name' => 'Child of '.$email, 'status' => 'active', 'user_id' => $user->id, 'education_class_id' => $this->class->id,
        ]));

        return [$student, $token];
    }

    public function test_admin_dashboard(): void
    {
        app(TenantContext::class)->runAs($this->tenant, fn () => Student::create(['name' => 'S', 'status' => 'active']));

        $this->as($this->adminToken)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonStructure(['data' => ['students', 'teachers', 'classes', 'attendance_today', 'fees', 'upcoming_exams']]);
    }

    public function test_teacher_dashboard_includes_operational_data(): void
    {
        [$user, $token] = $this->actor('teach2@peace.test', 'Teacher');
        app(TenantContext::class)->runAs($this->tenant, function () use ($user) {
            $teacher = \App\Modules\Education\Models\Teacher::create(['name' => 'T2', 'status' => 'active', 'user_id' => $user->id]);
            $this->class->update(['teacher_id' => $teacher->id]);
            Student::create(['name' => 'Kid', 'status' => 'active', 'education_class_id' => $this->class->id]);
        });

        $this->as($token)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'teacher')
            ->assertJsonPath('data.students', 1)
            ->assertJsonPath('data.unread_messages', 0)
            ->assertJsonStructure(['data' => [
                'assigned_classes', 'students', 'today_attendance',
                'pending_grading', 'recent_submissions', 'upcoming_exams', 'unread_messages',
            ]]);
    }

    public function test_student_dashboard_and_portal(): void
    {
        [$student, $token] = $this->makeStudentUser('kid@peace.test');
        // Mark one attendance so the percentage is computable.
        app(TenantContext::class)->runAs($this->tenant, fn () => Attendance::create([
            'student_id' => $student->id, 'education_class_id' => $this->class->id, 'date' => '2026-07-20', 'status' => 'present',
        ]));

        $this->as($token)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.attendance_percentage', 100);

        $this->as($token)->getJson('/api/v1/me/student')->assertOk()->assertJsonPath('data.id', $student->id);
        $this->as($token)->getJson('/api/v1/me/attendance')->assertOk()->assertJsonPath('data.summary.total', 1);
        $this->as($token)->getJson('/api/v1/me/fees')->assertOk()->assertJsonPath('data.due', 0);
        $this->as($token)->getJson('/api/v1/me/results')->assertOk();
        $this->as($token)->getJson('/api/v1/me/timetable')->assertOk();
    }

    public function test_parent_sees_only_their_children(): void
    {
        // Two students; guardian linked to only the first.
        [$childA, ] = $this->makeStudentUser('a@peace.test');
        [$childB, ] = $this->makeStudentUser('b@peace.test');

        [$parentUser, $parentToken] = $this->actor('parent@peace.test', 'Parent');
        app(TenantContext::class)->runAs($this->tenant, function () use ($parentUser, $childA) {
            $guardian = Guardian::create(['name' => 'Parent', 'user_id' => $parentUser->id]);
            $guardian->students()->attach($childA->id, ['tenant_id' => $this->tenant->id, 'is_primary' => true]);
        });

        // A fee due on child A.
        app(TenantContext::class)->runAs($this->tenant, fn () => StudentFee::create([
            'student_id' => $childA->id, 'title' => 'Fee', 'amount' => 300, 'status' => 'pending',
        ]));

        $this->as($parentToken)->getJson('/api/v1/me/children')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student.id', $childA->id)
            ->assertJsonPath('data.0.fees_due', 300);

        // Can view own child.
        $this->as($parentToken)->getJson("/api/v1/me/children/{$childA->id}/fees")->assertOk()->assertJsonPath('data.due', 300);

        // Cannot view a child that isn't theirs.
        $this->as($parentToken)->getJson("/api/v1/me/children/{$childB->id}/attendance")->assertStatus(403);
    }

    public function test_announcements_and_class_notice_flow(): void
    {
        // Admin publishes a mosque-wide announcement.
        $this->as($this->adminToken)->postJson('/api/v1/announcements', ['title' => 'Eid Holiday', 'body' => 'Closed Friday'])
            ->assertStatus(201);

        // Admin posts a class notice.
        $this->as($this->adminToken)->postJson('/api/v1/class-notices', [
            'education_class_id' => $this->class->id, 'title' => 'Bring books', 'body' => 'Tomorrow',
        ])->assertStatus(201);

        // A student can read both.
        [, $token] = $this->makeStudentUser('reader@peace.test');
        $this->as($token)->getJson('/api/v1/announcements')->assertOk()->assertJsonPath('data.0.title', 'Eid Holiday');
        $this->as($token)->getJson("/api/v1/class-notices?class_id={$this->class->id}")->assertOk()->assertJsonPath('data.0.title', 'Bring books');

        // A student cannot publish an announcement.
        $this->as($token)->postJson('/api/v1/announcements', ['title' => 'X', 'body' => 'Y'])->assertStatus(403);
    }

    public function test_contacts_lists_staff_a_member_can_message(): void
    {
        [, $parentToken] = $this->actor('parent2@peace.test', 'Parent');
        $this->actor('imam@peace.test', 'Imam');

        $res = $this->as($parentToken)->getJson('/api/v1/contacts')->assertOk();
        $names = collect($res->json('data'))->pluck('name');

        // Admin (from provisioning) + Imam are contactable; the parent isn't listed to itself.
        $this->assertTrue($names->contains('Admin'));
        $this->assertTrue($names->contains('Imam'));
        $this->assertFalse($names->contains('Parent'));
    }

    public function test_direct_messages(): void
    {
        [$parentUser, $parentToken] = $this->actor('p@peace.test', 'Parent');
        $adminUser = User::where('email', 'admin@peace.test')->first();

        // Parent messages the admin.
        $this->as($parentToken)->postJson('/api/v1/messages', ['recipient_id' => $adminUser->id, 'body' => 'Hello ustadh'])
            ->assertStatus(201);

        // Admin sees it in the inbox (unread).
        $this->as($this->adminToken)->getJson('/api/v1/messages')
            ->assertOk()
            ->assertJsonPath('data.unread', 1)
            ->assertJsonPath('data.messages.0.body', 'Hello ustadh');
    }

    public function test_device_token_registration(): void
    {
        [, $token] = $this->makeStudentUser('dev@peace.test');

        $this->as($token)->postJson('/api/v1/me/devices', ['token' => 'abc123', 'platform' => 'ios'])->assertOk();
        $this->assertDatabaseHas('device_tokens', ['token' => 'abc123', 'platform' => 'ios', 'tenant_id' => $this->tenant->id]);
    }
}
