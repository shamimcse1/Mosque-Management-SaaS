<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Concerns\BuildsStudentData;
use App\Modules\Education\Http\Api\Resources\StudentResource;
use App\Modules\Education\Models\Guardian;
use App\Modules\Education\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Parent (guardian) portal. Resolves the Guardian linked to the authenticated
 * user (guardians.user_id) and only exposes data for their own children. Gated
 * by education.self.
 */
class ParentPortalController extends ApiController
{
    use BuildsStudentData;

    /** GET /me/children */
    public function children(Request $request): JsonResponse
    {
        $guardian = $this->currentGuardian($request);
        if (! $guardian) {
            return $this->respondError('No guardian profile is linked to your account.', null, 403);
        }

        $children = $guardian->students()->with('educationClass')->get()->map(fn ($child) => [
            'student'                => new StudentResource($child),
            'attendance_percentage'  => $this->attendanceSummary(
                \App\Modules\Education\Models\Attendance::where('student_id', $child->id)->get()
            )['percentage'],
            'fees_due'               => $this->feesData($child)['due'],
        ]);

        return $this->respondOk($children, 'Children retrieved.');
    }

    public function attendance(Request $request, Student $student): JsonResponse
    {
        return $this->forChild($request, $student, fn () => $this->respondOk($this->attendanceData($student), 'Attendance retrieved.'));
    }

    public function results(Request $request, Student $student): JsonResponse
    {
        return $this->forChild($request, $student, fn () => $this->respondOk($this->resultsData($student), 'Results retrieved.'));
    }

    public function assignments(Request $request, Student $student): JsonResponse
    {
        return $this->forChild($request, $student, fn () => $this->respondOk($this->assignmentsData($student), 'Assignments retrieved.'));
    }

    public function fees(Request $request, Student $student): JsonResponse
    {
        return $this->forChild($request, $student, fn () => $this->respondOk($this->feesData($student), 'Fees retrieved.'));
    }

    protected function currentGuardian(Request $request): ?Guardian
    {
        return Guardian::where('user_id', $request->user()?->id)->first();
    }

    /** Authorize that $student is the current guardian's child, then run $callback. */
    protected function forChild(Request $request, Student $student, callable $callback): JsonResponse
    {
        $guardian = $this->currentGuardian($request);

        if (! $guardian || ! $guardian->students()->whereKey($student->id)->exists()) {
            return $this->respondError('This child is not linked to your account.', null, 403);
        }

        return $callback();
    }
}
