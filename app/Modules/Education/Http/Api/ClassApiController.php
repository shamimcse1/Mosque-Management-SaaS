<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\ClassApiRequest;
use App\Modules\Education\Http\Api\Requests\EnrollStudentRequest;
use App\Modules\Education\Http\Api\Resources\ClassResource;
use App\Modules\Education\Http\Api\Resources\EnrollmentResource;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Enrollment;
use App\Modules\Education\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $classes = EducationClass::query()
            ->with('teacher')
            ->withCount('students')
            ->when($request->input('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->when($request->input('academic_year'), fn ($q, $y) => $q->where('academic_year', $y))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return $this->respondPaginated($classes, ClassResource::collection($classes), 'Classes retrieved.');
    }

    public function store(ClassApiRequest $request): JsonResponse
    {
        $class = EducationClass::create($request->validated() + ['status' => $request->input('status', 'active')]);

        return $this->respondCreated(new ClassResource($class), 'Class created successfully.');
    }

    public function show(EducationClass $class): JsonResponse
    {
        $class->load(['teacher', 'sections.teacher', 'subjects'])->loadCount('students');

        return $this->respondOk(new ClassResource($class), 'Class retrieved.');
    }

    public function update(ClassApiRequest $request, EducationClass $class): JsonResponse
    {
        $class->update($request->validated());

        return $this->respondOk(new ClassResource($class), 'Class updated successfully.');
    }

    public function destroy(EducationClass $class): JsonResponse
    {
        $class->delete();

        return $this->respondNoContent('Class deleted.');
    }

    /** PUT /classes/{class}/subjects — set the subjects this class offers. */
    public function syncSubjects(Request $request, EducationClass $class): JsonResponse
    {
        $tenantId = app('tenant.context')->id();
        $data = $request->validate([
            'subject_ids'   => ['present', 'array'],
            'subject_ids.*' => [Rule::exists('subjects', 'id')->where('tenant_id', $tenantId)],
        ]);

        $payload = collect($data['subject_ids'])
            ->mapWithKeys(fn ($id) => [$id => ['tenant_id' => $tenantId]])
            ->all();

        $class->subjects()->sync($payload);

        return $this->respondOk(new ClassResource($class->load('subjects')), 'Subjects updated.');
    }

    /** GET /classes/{class}/students — the class roster (enrollments). */
    public function roster(EducationClass $class): JsonResponse
    {
        $enrollments = $class->enrollments()->with(['student', 'section'])->get();

        return $this->respondOk(EnrollmentResource::collection($enrollments), 'Roster retrieved.');
    }

    /** POST /classes/{class}/students — enroll a student (idempotent per class). */
    public function enroll(EnrollStudentRequest $request, EducationClass $class): JsonResponse
    {
        $data = $request->validated();

        $enrollment = Enrollment::updateOrCreate(
            ['student_id' => $data['student_id'], 'education_class_id' => $class->id],
            [
                'section_id'  => $data['section_id'] ?? null,
                'roll_no'     => $data['roll_no'] ?? null,
                'session'     => $data['session'] ?? $class->academic_year,
                'status'      => Enrollment::STATUS_ENROLLED,
                'enrolled_at' => now()->toDateString(),
            ]
        );

        // Keep the denormalized "current class" in sync for the web module + filters.
        Student::whereKey($data['student_id'])->update(['education_class_id' => $class->id]);

        return $this->respondOk(new EnrollmentResource($enrollment->load('section')), 'Student enrolled in class.');
    }

    /** DELETE /classes/{class}/students/{student} — remove an enrollment. */
    public function unenroll(EducationClass $class, Student $student): JsonResponse
    {
        Enrollment::where('education_class_id', $class->id)->where('student_id', $student->id)->delete();

        if ((int) $student->education_class_id === (int) $class->id) {
            $student->update(['education_class_id' => null]);
        }

        return $this->respondNoContent('Student removed from class.');
    }
}
