<?php

namespace Tests\Feature\Api;

use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Exam;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\Subject;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamApiTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected string $token;
    protected EducationClass $class;
    protected Student $student;
    protected Subject $math;
    protected Subject $sci;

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

        [$this->class, $this->student, $this->math, $this->sci] = app(TenantContext::class)->runAs($this->tenant, fn () => [
            EducationClass::create(['name' => 'Grade 5', 'status' => 'active']),
            Student::create(['name' => 'Hamza', 'status' => 'active']),
            Subject::create(['name' => 'Math', 'code' => 'MATH']),
            Subject::create(['name' => 'Science', 'code' => 'SCI']),
        ]);
    }

    protected function api(): self
    {
        return $this->withToken($this->token);
    }

    protected function makeExamWithSubjects(): Exam
    {
        $examId = $this->api()->postJson('/api/v1/exams', [
            'education_class_id' => $this->class->id, 'name' => 'Final', 'session' => '2026',
        ])->json('data.id');

        $this->api()->putJson("/api/v1/exams/{$examId}/subjects", [
            'subjects' => [
                ['subject_id' => $this->math->id, 'total_marks' => 100],
                ['subject_id' => $this->sci->id, 'total_marks' => 100],
            ],
        ])->assertOk();

        return Exam::find($examId);
    }

    public function test_exam_can_be_created_and_scheduled_with_subjects(): void
    {
        $exam = $this->makeExamWithSubjects();

        $this->api()->getJson("/api/v1/exams/{$exam->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Final')
            ->assertJsonCount(2, 'data.subjects');

        $this->assertDatabaseHas('exam_subject', ['exam_id' => $exam->id, 'subject_id' => $this->math->id, 'tenant_id' => $this->tenant->id]);
    }

    public function test_entering_marks_computes_grade_and_report_card_gpa(): void
    {
        $exam = $this->makeExamWithSubjects();

        // Math 90 → A+ (5.0); Science 55 → B (3.0). GPA = 4.0, overall 72.5% → A.
        $this->api()->putJson("/api/v1/exams/{$exam->id}/subjects/{$this->math->id}/marks", [
            'entries' => [['student_id' => $this->student->id, 'marks_obtained' => 90]],
        ])->assertOk();
        $this->api()->putJson("/api/v1/exams/{$exam->id}/subjects/{$this->sci->id}/marks", [
            'entries' => [['student_id' => $this->student->id, 'marks_obtained' => 55]],
        ])->assertOk();

        $this->assertDatabaseHas('exam_marks', ['exam_id' => $exam->id, 'student_id' => $this->student->id, 'subject_id' => $this->math->id, 'grade' => 'A+']);

        $card = $this->api()->getJson("/api/v1/students/{$this->student->id}/exams/{$exam->id}/report-card");
        $card->assertOk()
            ->assertJsonPath('data.total_obtained', 145)
            ->assertJsonPath('data.total_full', 200)
            ->assertJsonPath('data.percentage', 72.5)
            ->assertJsonPath('data.gpa', 4)
            ->assertJsonPath('data.grade', 'A')
            ->assertJsonCount(2, 'data.subjects');
    }

    public function test_marks_entry_is_idempotent(): void
    {
        $exam = $this->makeExamWithSubjects();

        $put = fn ($marks) => $this->api()->putJson("/api/v1/exams/{$exam->id}/subjects/{$this->math->id}/marks", [
            'entries' => [['student_id' => $this->student->id, 'marks_obtained' => $marks]],
        ]);

        $put(50)->assertOk();
        $put(90)->assertOk();

        $this->assertSame(1, \App\Modules\Education\Models\ExamMark::where('exam_id', $exam->id)->where('student_id', $this->student->id)->count());
        $this->assertDatabaseHas('exam_marks', ['exam_id' => $exam->id, 'marks_obtained' => 90.00, 'grade' => 'A+']);
    }

    public function test_exam_can_be_published(): void
    {
        $exam = $this->makeExamWithSubjects();

        $this->api()->postJson("/api/v1/exams/{$exam->id}/publish")
            ->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_results_endpoint_aggregates_per_student(): void
    {
        $exam = $this->makeExamWithSubjects();
        $this->api()->putJson("/api/v1/exams/{$exam->id}/subjects/{$this->math->id}/marks", [
            'entries' => [['student_id' => $this->student->id, 'marks_obtained' => 80]],
        ]);

        $this->api()->getJson("/api/v1/exams/{$exam->id}/results")
            ->assertOk()
            ->assertJsonPath('data.rows.0.student_id', $this->student->id)
            ->assertJsonPath('data.rows.0.gpa', 5);
    }
}
