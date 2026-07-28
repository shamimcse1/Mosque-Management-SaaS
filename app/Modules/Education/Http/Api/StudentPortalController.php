<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Concerns\BuildsStudentData;
use App\Modules\Education\Http\Api\Resources\StudentResource;
use App\Modules\Education\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Student self-service portal. Every endpoint resolves the Student record
 * linked to the authenticated user (students.user_id) and returns only that
 * student's own data. Gated by education.self.
 */
class StudentPortalController extends ApiController
{
    use BuildsStudentData;

    public function profile(Request $request): JsonResponse
    {
        return $this->withStudent($request, fn (Student $s) => $this->respondOk(
            new StudentResource($s->load('educationClass')), 'Profile retrieved.'
        ));
    }

    public function attendance(Request $request): JsonResponse
    {
        return $this->withStudent($request, fn (Student $s) => $this->respondOk($this->attendanceData($s), 'Attendance retrieved.'));
    }

    public function timetable(Request $request): JsonResponse
    {
        return $this->withStudent($request, fn (Student $s) => $this->respondOk($this->timetableData($s), 'Timetable retrieved.'));
    }

    public function results(Request $request): JsonResponse
    {
        return $this->withStudent($request, fn (Student $s) => $this->respondOk($this->resultsData($s), 'Results retrieved.'));
    }

    public function assignments(Request $request): JsonResponse
    {
        return $this->withStudent($request, fn (Student $s) => $this->respondOk($this->assignmentsData($s), 'Assignments retrieved.'));
    }

    public function fees(Request $request): JsonResponse
    {
        return $this->withStudent($request, fn (Student $s) => $this->respondOk($this->feesData($s), 'Fees retrieved.'));
    }

    /** Resolve the current student or return a 403, then run the callback. */
    protected function withStudent(Request $request, callable $callback): JsonResponse
    {
        $student = Student::where('user_id', $request->user()?->id)->first();

        if (! $student) {
            return $this->respondError('No student profile is linked to your account.', null, 403);
        }

        return $callback($student);
    }
}
