<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\StoreStudentRequest;
use App\Modules\Education\Http\Api\Requests\UpdateStudentRequest;
use App\Modules\Education\Http\Api\Resources\GuardianResource;
use App\Modules\Education\Http\Api\Resources\StudentDocumentResource;
use App\Modules\Education\Http\Api\Resources\StudentResource;
use App\Modules\Education\Models\Guardian;
use App\Modules\Education\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentApiController extends ApiController
{
    /** GET /students — searchable, filterable, paginated list. */
    public function index(Request $request): JsonResponse
    {
        $students = Student::query()
            ->with('educationClass')
            ->when($request->input('q'), function ($q, $term) {
                $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('registration_no', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%"));
            })
            ->when($request->input('class_id'), fn ($q, $id) => $q->where('education_class_id', $id))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('session'), fn ($q, $s) => $q->where('session', $s))
            ->when($request->input('gender'), fn ($q, $g) => $q->where('gender', $g))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return $this->respondPaginated($students, StudentResource::collection($students), 'Students retrieved.');
    }

    /** POST /students */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = Student::create($request->validated() + [
            'status' => $request->input('status', 'active'),
        ]);

        return $this->respondCreated(new StudentResource($student), 'Student created successfully.');
    }

    /** GET /students/{student} */
    public function show(Student $student): JsonResponse
    {
        $student->load(['educationClass', 'guardians', 'documents']);

        return $this->respondOk(new StudentResource($student), 'Student retrieved.');
    }

    /** PUT/PATCH /students/{student} */
    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $student->update($request->validated());

        return $this->respondOk(new StudentResource($student->fresh('educationClass')), 'Student updated successfully.');
    }

    /** POST /students/{student}/archive — soft retire without deleting records. */
    public function archive(Student $student): JsonResponse
    {
        $student->update(['status' => 'archived']);

        return $this->respondOk(new StudentResource($student), 'Student archived.');
    }

    /** DELETE /students/{student} */
    public function destroy(Student $student): JsonResponse
    {
        $student->delete();

        return $this->respondNoContent('Student deleted.');
    }

    /** POST /students/{student}/guardians — link an existing or new guardian. */
    public function attachGuardian(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'guardian_id'  => ['nullable', Rule::exists('guardians', 'id')->where('tenant_id', app('tenant.context')->id())],
            'name'         => ['required_without:guardian_id', 'string', 'max:255'],
            'relationship' => ['nullable', 'string', 'max:40'],
            'phone'        => ['nullable', 'string', 'max:40'],
            'email'        => ['nullable', 'email', 'max:255'],
            'is_primary'   => ['boolean'],
        ]);

        $guardian = $data['guardian_id'] ?? false
            ? Guardian::findOrFail($data['guardian_id'])
            : Guardian::create([
                'name'         => $data['name'],
                'relationship' => $data['relationship'] ?? null,
                'phone'        => $data['phone'] ?? null,
                'email'        => $data['email'] ?? null,
            ]);

        $student->guardians()->syncWithoutDetaching([
            $guardian->id => [
                'tenant_id'    => app('tenant.context')->id(),
                'relationship' => $data['relationship'] ?? $guardian->relationship,
                'is_primary'   => $request->boolean('is_primary'),
            ],
        ]);

        return $this->respondOk(
            GuardianResource::collection($student->guardians()->get()),
            'Guardian linked.'
        );
    }

    /** DELETE /students/{student}/guardians/{guardian} */
    public function detachGuardian(Student $student, Guardian $guardian): JsonResponse
    {
        $student->guardians()->detach($guardian->id);

        return $this->respondNoContent('Guardian unlinked.');
    }

    /** POST /students/{student}/documents — upload a document file. */
    public function uploadDocument(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type'  => ['nullable', 'string', 'max:40'],
            'file'  => ['required', 'file', 'max:10240'], // 10 MB
        ]);

        $path = $request->file('file')->store("students/{$student->id}", 'public');

        $doc = $student->documents()->create([
            'title'       => $data['title'],
            'type'        => $data['type'] ?? null,
            'path'        => $path,
            'disk'        => 'public',
            'uploaded_by' => $request->user()?->id,
        ]);

        return $this->respondCreated(new StudentDocumentResource($doc), 'Document uploaded.');
    }

    /** DELETE /students/{student}/documents/{document} */
    public function deleteDocument(Student $student, \App\Modules\Education\Models\StudentDocument $document): JsonResponse
    {
        abort_unless($document->student_id === $student->id, 404);

        \Illuminate\Support\Facades\Storage::disk($document->disk ?: 'public')->delete($document->path);
        $document->delete();

        return $this->respondNoContent('Document deleted.');
    }
}
