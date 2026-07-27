<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Exam;
use App\Modules\Education\Models\ExamResult;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\Teacher;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EducationModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    /** @return array{tenant: Tenant, admin: User} */
    protected function makeTenant(string $slug = 'peace'): array
    {
        $tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );

        return ['tenant' => $tenant, 'admin' => User::where('email', "admin@{$slug}.test")->first()];
    }

    protected function seedClassWithStudents(Tenant $tenant): array
    {
        return app(TenantContext::class)->runAs($tenant, function () {
            $class = EducationClass::create(['name' => 'Hifz-1', 'monthly_fee' => 800, 'status' => 'active']);
            $a = Student::create(['name' => 'Ahmed', 'education_class_id' => $class->id, 'status' => 'active']);
            $b = Student::create(['name' => 'Bilal', 'education_class_id' => $class->id, 'status' => 'active']);
            $exam = $class->exams()->create(['name' => 'Mid-term', 'total_marks' => 100]);

            return compact('class', 'a', 'b', 'exam');
        });
    }

    public function test_grade_scale(): void
    {
        $this->assertSame('A+', ExamResult::gradeFor(85));
        $this->assertSame('A', ExamResult::gradeFor(72));
        $this->assertSame('C', ExamResult::gradeFor(45));
        $this->assertSame('F', ExamResult::gradeFor(20));
    }

    public function test_admin_can_create_a_teacher(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->post('http://peace.localhost/education/teachers', ['name' => 'Qari Sahib', 'status' => 'active'])
            ->assertRedirect();

        $this->assertSame(1, Teacher::withoutTenant()->where('tenant_id', $tenant->id)->count());
    }

    public function test_student_fee_is_recorded_and_month_is_unique(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        ['a' => $student] = $this->seedClassWithStudents($tenant);

        $payload = ['period' => '2026-06', 'amount' => '800', 'method' => 'cash', 'paid_at' => '2026-06-05'];

        $this->actingAs($admin)->post("http://peace.localhost/education/students/{$student->id}/fees", $payload)->assertRedirect();
        $this->assertSame(1, $student->fees()->count());

        $this->actingAs($admin)
            ->post("http://peace.localhost/education/students/{$student->id}/fees", $payload)
            ->assertSessionHasErrors('period');
        $this->assertSame(1, $student->fresh()->fees()->count());
    }

    public function test_results_entry_creates_auto_graded_results(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        ['exam' => $exam, 'a' => $a, 'b' => $b] = $this->seedClassWithStudents($tenant);

        $this->actingAs($admin)
            ->put("http://peace.localhost/education/exams/{$exam->id}/results", [
                'marks' => [$a->id => 85, $b->id => 45],
            ])
            ->assertRedirect();

        $ra = ExamResult::withoutTenant()->where('exam_id', $exam->id)->where('student_id', $a->id)->first();
        $rb = ExamResult::withoutTenant()->where('exam_id', $exam->id)->where('student_id', $b->id)->first();

        $this->assertSame('A+', $ra->grade);           // 85/100
        $this->assertSame('C', $rb->grade);            // 45/100
        $this->assertSame(85.0, (float) $ra->marks_obtained);
    }

    public function test_results_entry_is_idempotent_upsert(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        ['exam' => $exam, 'a' => $a] = $this->seedClassWithStudents($tenant);
        $url = "http://peace.localhost/education/exams/{$exam->id}/results";

        $this->actingAs($admin)->put($url, ['marks' => [$a->id => 50]]);
        $this->actingAs($admin)->put($url, ['marks' => [$a->id => 90]]); // correction

        $this->assertSame(1, ExamResult::withoutTenant()->where('exam_id', $exam->id)->count());
        $this->assertSame('A+', ExamResult::withoutTenant()->where('exam_id', $exam->id)->first()->grade);
    }

    public function test_students_are_isolated_per_tenant(): void
    {
        ['admin' => $peaceAdmin] = $this->makeTenant('peace');
        ['tenant' => $noor] = $this->makeTenant('noor');
        app(TenantContext::class)->runAs($noor, fn () => Student::create(['name' => 'Noor Student', 'status' => 'active']));

        $this->actingAs($peaceAdmin)
            ->get('http://peace.localhost/education/students')
            ->assertOk()
            ->assertDontSee('Noor Student');
    }

    public function test_revoked_education_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.education', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/education/students')->assertForbidden();
    }
}
