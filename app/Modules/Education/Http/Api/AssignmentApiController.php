<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\AssignmentApiRequest;
use App\Modules\Education\Http\Api\Requests\GradeSubmissionRequest;
use App\Modules\Education\Http\Api\Requests\SubmitAssignmentRequest;
use App\Modules\Education\Http\Api\Resources\AssignmentResource;
use App\Modules\Education\Http\Api\Resources\SubmissionResource;
use App\Modules\Education\Models\Assignment;
use App\Modules\Education\Models\AssignmentSubmission;
use App\Modules\Education\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $assignments = Assignment::query()
            ->when($request->input('class_id'), fn ($q, $id) => $q->where('education_class_id', $id))
            ->when($request->input('subject_id'), fn ($q, $id) => $q->where('subject_id', $id))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->withCount('submissions')
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return $this->respondPaginated($assignments, AssignmentResource::collection($assignments), 'Assignments retrieved.');
    }

    public function store(AssignmentApiRequest $request): JsonResponse
    {
        $data = $request->validated();
        unset($data['attachment']);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('assignments', 'public');
        }

        $assignment = Assignment::create($data + ['status' => $request->input('status', Assignment::STATUS_PUBLISHED)]);

        return $this->respondCreated(new AssignmentResource($assignment), 'Assignment created successfully.');
    }

    public function show(Assignment $assignment): JsonResponse
    {
        $assignment->load('subject')->loadCount('submissions');

        return $this->respondOk(new AssignmentResource($assignment), 'Assignment retrieved.');
    }

    public function update(AssignmentApiRequest $request, Assignment $assignment): JsonResponse
    {
        $data = $request->validated();
        unset($data['attachment']);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('assignments', 'public');
        }

        $assignment->update($data);

        return $this->respondOk(new AssignmentResource($assignment), 'Assignment updated successfully.');
    }

    public function destroy(Assignment $assignment): JsonResponse
    {
        $assignment->delete();

        return $this->respondNoContent('Assignment deleted.');
    }

    /** POST /assignments/{assignment}/submit — the authenticated student submits. */
    public function submit(SubmitAssignmentRequest $request, Assignment $assignment): JsonResponse
    {
        $student = $this->currentStudent($request);
        if (! $student) {
            return $this->respondError('No student profile is linked to your account.', null, 403);
        }

        $attributes = [
            'content'      => $request->input('content'),
            'submitted_at' => now(),
            'status'       => AssignmentSubmission::STATUS_SUBMITTED,
        ];
        if ($request->hasFile('attachment')) {
            $attributes['attachment_path'] = $request->file('attachment')->store('submissions', 'public');
        }

        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            $attributes
        );

        return $this->respondOk(new SubmissionResource($submission), 'Assignment submitted.');
    }

    /** GET /assignments/{assignment}/submissions — teacher view. */
    public function submissions(Assignment $assignment): JsonResponse
    {
        $submissions = $assignment->submissions()->with('student')->latest('submitted_at')->get();

        return $this->respondOk(SubmissionResource::collection($submissions), 'Submissions retrieved.');
    }

    /** POST /submissions/{submission}/grade — teacher grades a submission. */
    public function grade(GradeSubmissionRequest $request, AssignmentSubmission $submission): JsonResponse
    {
        $submission->update([
            'marks'     => $request->input('marks'),
            'feedback'  => $request->input('feedback'),
            'status'    => AssignmentSubmission::STATUS_GRADED,
            'graded_by' => $request->user()?->id,
        ]);

        return $this->respondOk(new SubmissionResource($submission), 'Submission graded.');
    }

    /** The Student record linked to the authenticated user, if any. */
    protected function currentStudent(Request $request): ?Student
    {
        return Student::where('user_id', $request->user()?->id)->first();
    }
}
