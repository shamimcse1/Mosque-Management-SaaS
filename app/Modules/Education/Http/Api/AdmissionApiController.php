<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\ReviewAdmissionRequest;
use App\Modules\Education\Http\Api\Requests\SubmitAdmissionRequest;
use App\Modules\Education\Http\Api\Resources\AdmissionResource;
use App\Modules\Education\Http\Api\Resources\StudentResource;
use App\Modules\Education\Models\Admission;
use App\Modules\Education\Models\Guardian;
use App\Modules\Education\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admission workflow: submit → approve/reject → enroll (converts the applicant
 * into a Student). Submission may be public (X-Tenant header); the review
 * actions require education.manage.
 */
class AdmissionApiController extends ApiController
{
    /** POST /admissions (public or admin) */
    public function submit(SubmitAdmissionRequest $request): JsonResponse
    {
        $admission = Admission::create($request->validated() + [
            'status' => Admission::STATUS_PENDING,
        ]);

        // Human-friendly application number once the id is known.
        $admission->update([
            'application_no' => 'ADM-'.now()->format('Y').'-'.str_pad((string) $admission->id, 5, '0', STR_PAD_LEFT),
        ]);

        return $this->respondCreated(new AdmissionResource($admission), 'Admission application submitted.');
    }

    /** GET /admissions (admin) */
    public function index(Request $request): JsonResponse
    {
        $admissions = Admission::query()
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%")->orWhere('application_no', 'like', "%{$term}%"))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return $this->respondPaginated($admissions, AdmissionResource::collection($admissions), 'Admissions retrieved.');
    }

    /** GET /admissions/{admission} */
    public function show(Admission $admission): JsonResponse
    {
        return $this->respondOk(new AdmissionResource($admission), 'Admission retrieved.');
    }

    /** POST /admissions/{admission}/approve */
    public function approve(ReviewAdmissionRequest $request, Admission $admission): JsonResponse
    {
        if ($admission->status !== Admission::STATUS_PENDING) {
            return $this->respondError('Only pending applications can be approved.', null, 422);
        }

        $admission->update([
            'status'       => Admission::STATUS_APPROVED,
            'review_notes' => $request->input('review_notes'),
            'reviewed_by'  => $request->user()?->id,
            'reviewed_at'  => now(),
        ]);

        return $this->respondOk(new AdmissionResource($admission), 'Admission approved.');
    }

    /** POST /admissions/{admission}/reject */
    public function reject(ReviewAdmissionRequest $request, Admission $admission): JsonResponse
    {
        if (in_array($admission->status, [Admission::STATUS_ENROLLED], true)) {
            return $this->respondError('An enrolled application cannot be rejected.', null, 422);
        }

        $admission->update([
            'status'       => Admission::STATUS_REJECTED,
            'review_notes' => $request->input('review_notes'),
            'reviewed_by'  => $request->user()?->id,
            'reviewed_at'  => now(),
        ]);

        return $this->respondOk(new AdmissionResource($admission), 'Admission rejected.');
    }

    /** POST /admissions/{admission}/enroll — convert applicant to a Student. */
    public function enroll(ReviewAdmissionRequest $request, Admission $admission): JsonResponse
    {
        if ($admission->status === Admission::STATUS_ENROLLED) {
            return $this->respondError('This application is already enrolled.', null, 422);
        }
        if ($admission->status === Admission::STATUS_REJECTED) {
            return $this->respondError('A rejected application cannot be enrolled.', null, 422);
        }

        $student = DB::transaction(function () use ($request, $admission) {
            $student = Student::create([
                'education_class_id' => $request->input('education_class_id', $admission->education_class_id),
                'name'               => $admission->name,
                'guardian_name'      => $admission->guardian_name,
                'phone'              => $admission->phone,
                'email'              => $admission->email,
                'date_of_birth'      => $admission->date_of_birth,
                'gender'             => $admission->gender,
                'address'            => $admission->address,
                'previous_education' => $admission->previous_education,
                'admission_date'     => now()->toDateString(),
                'status'             => 'active',
            ]);

            // Carry the guardian across as a linked record.
            if ($admission->guardian_name) {
                $guardian = Guardian::create([
                    'name'         => $admission->guardian_name,
                    'relationship' => $admission->guardian_relationship,
                    'phone'        => $admission->guardian_phone,
                ]);
                $student->guardians()->attach($guardian->id, [
                    'tenant_id'    => $admission->tenant_id,
                    'relationship' => $admission->guardian_relationship,
                    'is_primary'   => true,
                ]);
            }

            $admission->update([
                'status'      => Admission::STATUS_ENROLLED,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
                'student_id'  => $student->id,
            ]);

            return $student;
        });

        return $this->respondCreated([
            'admission' => new AdmissionResource($admission->fresh()),
            'student'   => new StudentResource($student),
        ], 'Applicant enrolled as a student.');
    }
}
