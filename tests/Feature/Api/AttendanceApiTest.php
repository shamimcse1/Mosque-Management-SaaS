<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Education\Models\Attendance;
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

class AttendanceApiTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected string $token;
    protected EducationClass $class;
    protected Student $a;
    protected Student $b;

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

        [$this->class, $this->a, $this->b] = app(TenantContext::class)->runAs($this->tenant, fn () => [
            EducationClass::create(['name' => 'Hifz A', 'status' => 'active']),
            Student::create(['name' => 'Ahmed', 'status' => 'active']),
            Student::create(['name' => 'Bilal', 'status' => 'active']),
        ]);
    }

    protected function login(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password'])->json('data.token');
    }

    protected function api(): self
    {
        return $this->withToken($this->token);
    }

    public function test_teacher_can_mark_class_attendance(): void
    {
        $res = $this->api()->postJson("/api/v1/classes/{$this->class->id}/attendance", [
            'date' => '2026-07-20',
            'entries' => [
                ['student_id' => $this->a->id, 'status' => 'present'],
                ['student_id' => $this->b->id, 'status' => 'absent', 'note' => 'Sick'],
            ],
        ]);

        $res->assertOk()->assertJsonCount(2, 'data');
        $this->assertDatabaseHas('attendance', ['student_id' => $this->a->id, 'status' => 'present', 'date' => '2026-07-20']);
        $this->assertDatabaseHas('attendance', ['student_id' => $this->b->id, 'status' => 'absent', 'note' => 'Sick']);
    }

    public function test_marking_is_idempotent_and_updates(): void
    {
        $mark = fn ($status) => $this->api()->postJson("/api/v1/classes/{$this->class->id}/attendance", [
            'date' => '2026-07-20',
            'entries' => [['student_id' => $this->a->id, 'status' => $status]],
        ]);

        $mark('absent')->assertOk();
        $mark('present')->assertOk();

        $this->assertSame(1, Attendance::where('student_id', $this->a->id)->whereDate('date', '2026-07-20')->count());
        $this->assertDatabaseHas('attendance', ['student_id' => $this->a->id, 'status' => 'present']);
    }

    public function test_class_daily_view_returns_summary(): void
    {
        $this->api()->postJson("/api/v1/classes/{$this->class->id}/attendance", [
            'date' => '2026-07-20',
            'entries' => [
                ['student_id' => $this->a->id, 'status' => 'present'],
                ['student_id' => $this->b->id, 'status' => 'late'],
            ],
        ]);

        $this->api()->getJson("/api/v1/classes/{$this->class->id}/attendance?date=2026-07-20")
            ->assertOk()
            ->assertJsonPath('data.summary.total', 2)
            ->assertJsonPath('data.summary.present', 1)
            ->assertJsonPath('data.summary.late', 1)
            ->assertJsonPath('data.summary.percentage', 100);
    }

    public function test_student_history_computes_percentage(): void
    {
        // 3 present, 1 absent → 75%.
        foreach (['2026-07-01' => 'present', '2026-07-02' => 'present', '2026-07-03' => 'present', '2026-07-04' => 'absent'] as $date => $status) {
            $this->api()->postJson("/api/v1/classes/{$this->class->id}/attendance", [
                'date' => $date, 'entries' => [['student_id' => $this->a->id, 'status' => $status]],
            ]);
        }

        $this->api()->getJson("/api/v1/students/{$this->a->id}/attendance")
            ->assertOk()
            ->assertJsonPath('data.summary.total', 4)
            ->assertJsonPath('data.summary.percentage', 75);
    }

    public function test_monthly_report_groups_by_student(): void
    {
        $this->api()->postJson("/api/v1/classes/{$this->class->id}/attendance", [
            'date' => '2026-07-10',
            'entries' => [
                ['student_id' => $this->a->id, 'status' => 'present'],
                ['student_id' => $this->b->id, 'status' => 'absent'],
            ],
        ]);

        $this->api()->getJson("/api/v1/classes/{$this->class->id}/attendance/report?month=2026-07")
            ->assertOk()
            ->assertJsonPath('data.month', '2026-07')
            ->assertJsonCount(2, 'data.rows');
    }

    public function test_validation_rejects_bad_status(): void
    {
        $this->api()->postJson("/api/v1/classes/{$this->class->id}/attendance", [
            'date' => '2026-07-20',
            'entries' => [['student_id' => $this->a->id, 'status' => 'teleported']],
        ])->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_student_role_cannot_mark_attendance(): void
    {
        $user = User::create(['tenant_id' => $this->tenant->id, 'name' => 'S', 'email' => 's@peace.test', 'password' => bcrypt('password')]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
        $user->assignRole('Student');
        $sToken = $this->login('s@peace.test');

        $this->withToken($sToken)->postJson("/api/v1/classes/{$this->class->id}/attendance", [
            'date' => '2026-07-20', 'entries' => [['student_id' => $this->a->id, 'status' => 'present']],
        ])->assertStatus(403);
    }

    public function test_timetable_crud_and_ordering(): void
    {
        $make = fn ($day, $start) => $this->api()->postJson('/api/v1/timetables', [
            'education_class_id' => $this->class->id, 'day' => $day, 'start_time' => $start, 'end_time' => '10:00',
        ])->assertStatus(201);

        $make('monday', '09:00');
        $make('saturday', '08:00');
        $make('saturday', '07:00');

        $this->api()->getJson("/api/v1/classes/{$this->class->id}/timetable")
            ->assertOk()
            // saturday (07:00) first, then saturday 08:00, then monday.
            ->assertJsonPath('data.0.day', 'saturday')
            ->assertJsonPath('data.0.start_time', '07:00')
            ->assertJsonPath('data.2.day', 'monday');
    }

    public function test_timetable_rejects_end_before_start(): void
    {
        $this->api()->postJson('/api/v1/timetables', [
            'education_class_id' => $this->class->id, 'day' => 'monday', 'start_time' => '10:00', 'end_time' => '09:00',
        ])->assertStatus(422)->assertJsonPath('success', false);
    }
}
