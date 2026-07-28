<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\TeacherApiRequest;
use App\Modules\Education\Http\Api\Resources\TeacherResource;
use App\Modules\Education\Models\Subject;
use App\Modules\Education\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $teachers = Teacher::query()
            ->when($request->input('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%")->orWhere('specialization', 'like', "%{$term}%"))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return $this->respondPaginated($teachers, TeacherResource::collection($teachers), 'Teachers retrieved.');
    }

    public function store(TeacherApiRequest $request): JsonResponse
    {
        $teacher = Teacher::create($request->validated() + ['status' => $request->input('status', 'active')]);

        return $this->respondCreated(new TeacherResource($teacher), 'Teacher created successfully.');
    }

    public function show(Teacher $teacher): JsonResponse
    {
        $teacher->load(['classes', 'subjects']);

        return $this->respondOk(new TeacherResource($teacher), 'Teacher retrieved.');
    }

    public function update(TeacherApiRequest $request, Teacher $teacher): JsonResponse
    {
        $teacher->update($request->validated());

        return $this->respondOk(new TeacherResource($teacher), 'Teacher updated successfully.');
    }

    public function destroy(Teacher $teacher): JsonResponse
    {
        $teacher->delete();

        return $this->respondNoContent('Teacher deleted.');
    }

    /** POST /teachers/{teacher}/subjects — assign a subject (optionally within a class). */
    public function assignSubject(Request $request, Teacher $teacher): JsonResponse
    {
        $tenantId = app('tenant.context')->id();
        $data = $request->validate([
            'subject_id'        => ['required', Rule::exists('subjects', 'id')->where('tenant_id', $tenantId)],
            'education_class_id' => ['nullable', Rule::exists('education_classes', 'id')->where('tenant_id', $tenantId)],
        ]);

        if ($teacher->subjects()->where('subjects.id', $data['subject_id'])->exists()) {
            $teacher->subjects()->updateExistingPivot($data['subject_id'], [
                'education_class_id' => $data['education_class_id'] ?? null,
            ]);
        } else {
            $teacher->subjects()->attach($data['subject_id'], [
                'tenant_id'          => $tenantId,
                'education_class_id' => $data['education_class_id'] ?? null,
            ]);
        }

        return $this->respondOk(
            TeacherResource::make($teacher->load('subjects')),
            'Subject assigned to teacher.'
        );
    }

    /** DELETE /teachers/{teacher}/subjects/{subject} */
    public function unassignSubject(Teacher $teacher, Subject $subject): JsonResponse
    {
        $teacher->subjects()->detach($subject->id);

        return $this->respondNoContent('Subject unassigned.');
    }
}
