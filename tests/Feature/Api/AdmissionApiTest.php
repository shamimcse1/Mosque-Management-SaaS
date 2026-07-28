<?php

namespace Tests\Feature\Api;

use App\Modules\Education\Models\Admission;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionApiTest extends TestCase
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

    public function test_public_can_submit_an_application_with_a_tenant_header(): void
    {
        $this->makeTenant('peace');

        $res = $this->withHeaders(['X-Tenant' => 'peace'])->postJson('/api/v1/admissions/apply', [
            'name' => 'New Applicant',
            'guardian_name' => 'Parent One',
            'guardian_phone' => '0180000000',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.name', 'New Applicant');

        $this->assertStringStartsWith('ADM-', $res->json('data.application_no'));
    }

    public function test_application_without_tenant_context_is_rejected(): void
    {
        $this->makeTenant('peace');

        $this->postJson('/api/v1/admissions/apply', [
            'name' => 'X', 'guardian_name' => 'Y', 'guardian_phone' => '1',
        ])->assertStatus(400)->assertJsonPath('success', false);
    }

    public function test_full_workflow_submit_approve_enroll_creates_a_student(): void
    {
        $this->makeTenant('peace');
        $token = $this->token('admin@peace.test');

        $admissionId = $this->withHeaders(['X-Tenant' => 'peace'])->postJson('/api/v1/admissions/apply', [
            'name' => 'Ibrahim', 'date_of_birth' => '2015-05-01', 'gender' => 'male',
            'guardian_name' => 'Abu Ibrahim', 'guardian_phone' => '0190000000', 'guardian_relationship' => 'father',
        ])->json('data.id');

        // Approve.
        $this->withToken($token)->postJson("/api/v1/admissions/{$admissionId}/approve", ['review_notes' => 'Looks good'])
            ->assertOk()->assertJsonPath('data.status', 'approved');

        // Enroll → creates a Student + primary guardian.
        $enroll = $this->withToken($token)->postJson("/api/v1/admissions/{$admissionId}/enroll");
        $enroll->assertStatus(201)
            ->assertJsonPath('data.admission.status', 'enrolled')
            ->assertJsonPath('data.student.name', 'Ibrahim');

        $this->assertDatabaseHas('students', ['name' => 'Ibrahim', 'status' => 'active']);
        $this->assertDatabaseHas('guardians', ['name' => 'Abu Ibrahim']);
    }

    public function test_enrolled_application_cannot_be_enrolled_again(): void
    {
        $this->makeTenant('peace');
        $token = $this->token('admin@peace.test');

        $id = $this->withHeaders(['X-Tenant' => 'peace'])->postJson('/api/v1/admissions/apply', [
            'name' => 'Once', 'guardian_name' => 'G', 'guardian_phone' => '1',
        ])->json('data.id');

        $this->withToken($token)->postJson("/api/v1/admissions/{$id}/approve");
        $this->withToken($token)->postJson("/api/v1/admissions/{$id}/enroll")->assertStatus(201);
        $this->withToken($token)->postJson("/api/v1/admissions/{$id}/enroll")->assertStatus(422);
    }

    public function test_review_endpoints_require_manage_permission(): void
    {
        $this->makeTenant('peace');

        // No token → unauthenticated.
        $this->postJson('/api/v1/admissions/1/approve')->assertStatus(401);
    }
}
