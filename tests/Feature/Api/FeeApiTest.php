<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Education\Models\EducationClass;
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

class FeeApiTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected string $token;
    protected Student $student;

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
        $this->student = app(TenantContext::class)->runAs($this->tenant, fn () => Student::create(['name' => 'Rifat', 'status' => 'active']));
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

    protected function api(): self
    {
        return $this->as($this->token);
    }

    protected function assignFee(float $amount = 1000): int
    {
        return $this->api()->postJson('/api/v1/student-fees', [
            'student_id' => $this->student->id, 'title' => 'July Tuition', 'amount' => $amount, 'period' => '2026-07',
        ])->json('data.id');
    }

    public function test_fee_category_crud(): void
    {
        $id = $this->api()->postJson('/api/v1/fee-categories', ['name' => 'Tuition', 'default_amount' => 500, 'frequency' => 'monthly'])
            ->assertStatus(201)->json('data.id');

        $this->api()->getJson("/api/v1/fee-categories/{$id}")->assertOk()->assertJsonPath('data.name', 'Tuition');
        $this->api()->putJson("/api/v1/fee-categories/{$id}", ['name' => 'Monthly Tuition'])->assertOk()->assertJsonPath('data.name', 'Monthly Tuition');
    }

    public function test_assign_fee_to_student(): void
    {
        $id = $this->assignFee(1000);

        $this->assertDatabaseHas('student_fees', ['id' => $id, 'student_id' => $this->student->id, 'status' => 'pending', 'tenant_id' => $this->tenant->id]);
        $this->api()->getJson("/api/v1/student-fees/{$id}")->assertOk()->assertJsonPath('data.balance', 1000);
    }

    public function test_partial_then_full_payment_transitions_status(): void
    {
        $id = $this->assignFee(1000);

        // Partial 400 → status partial, balance 600.
        $this->api()->postJson("/api/v1/student-fees/{$id}/payments", ['amount' => 400])
            ->assertStatus(201)
            ->assertJsonPath('data.total_paid', 400)
            ->assertJsonPath('data.balance', 600)
            ->assertJsonPath('data.status', 'partial');

        $this->assertStringStartsWith('RCP-', (string) $this->api()->getJson("/api/v1/student-fees/{$id}/payments")->json('data.0.receipt_no'));

        // Pay remaining 600 → paid.
        $this->api()->postJson("/api/v1/student-fees/{$id}/payments", ['amount' => 600, 'method' => 'mobile'])
            ->assertStatus(201)
            ->assertJsonPath('data.balance', 0)
            ->assertJsonPath('data.status', 'paid');

        $this->assertDatabaseHas('student_fees', ['id' => $id, 'status' => 'paid']);
        $this->assertSame(2, \App\Modules\Education\Models\Payment::where('student_fee_id', $id)->count());
    }

    public function test_overpayment_is_rejected(): void
    {
        $id = $this->assignFee(1000);

        $this->api()->postJson("/api/v1/student-fees/{$id}/payments", ['amount' => 1500])
            ->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_waived_fee_cannot_be_paid(): void
    {
        $id = $this->assignFee(1000);
        $this->api()->postJson("/api/v1/student-fees/{$id}/waive")->assertOk()->assertJsonPath('data.status', 'waived');

        $this->api()->postJson("/api/v1/student-fees/{$id}/payments", ['amount' => 100])->assertStatus(422);
    }

    public function test_bulk_assign_to_class(): void
    {
        $class = app(TenantContext::class)->runAs($this->tenant, function () {
            $c = EducationClass::create(['name' => 'Grade 1', 'status' => 'active']);
            Student::create(['name' => 'S1', 'status' => 'active', 'education_class_id' => $c->id]);
            Student::create(['name' => 'S2', 'status' => 'active', 'education_class_id' => $c->id]);

            return $c;
        });

        $this->api()->postJson('/api/v1/student-fees/bulk', [
            'education_class_id' => $class->id, 'title' => 'Exam Fee', 'amount' => 200,
        ])->assertStatus(201)->assertJsonPath('data.assigned', 2);

        $this->assertSame(2, StudentFee::where('title', 'Exam Fee')->count());
    }

    public function test_collection_and_due_reports(): void
    {
        $id = $this->assignFee(1000);
        $this->api()->postJson("/api/v1/student-fees/{$id}/payments", ['amount' => 400, 'paid_at' => now()->toDateString()]);

        $this->api()->getJson('/api/v1/fees/reports/collection')
            ->assertOk()->assertJsonPath('data.total', 400)->assertJsonPath('data.count', 1);

        $this->api()->getJson('/api/v1/fees/reports/due')
            ->assertOk()->assertJsonPath('data.total_due', 600)->assertJsonPath('data.count', 1);
    }

    public function test_accountant_can_manage_fees_but_teacher_cannot(): void
    {
        $acc = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Acc', 'email' => 'acc@peace.test', 'password' => bcrypt('password')]);
        $teach = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Tch', 'email' => 'tch@peace.test', 'password' => bcrypt('password')]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
        $acc->assignRole('Accountant');
        $teach->assignRole('Teacher');

        $this->as($this->login('acc@peace.test'))->getJson('/api/v1/fee-categories')->assertOk();
        $this->as($this->login('tch@peace.test'))->getJson('/api/v1/fee-categories')->assertStatus(403);
    }
}
