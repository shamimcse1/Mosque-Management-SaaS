<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Concerns\BuildsStudentData;
use App\Modules\Education\Http\Api\Resources\ClassResource;
use App\Modules\Education\Models\Assignment;
use App\Modules\Education\Models\AssignmentSubmission;
use App\Modules\Education\Models\Attendance;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Exam;
use App\Modules\Education\Models\Guardian;
use App\Modules\Education\Models\Payment;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\StudentFee;
use App\Modules\Education\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Role-aware dashboard. Returns an admin, teacher, student or parent payload
 * depending on who is asking. Every authenticated education user can call it.
 */
class DashboardApiController extends ApiController
{
    use BuildsStudentData;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->can('education.manage')) {
            return $this->respondOk($this->adminDashboard(), 'Admin dashboard.');
        }

        if ($teacher = Teacher::where('user_id', $user->id)->first()) {
            return $this->respondOk($this->teacherDashboard($teacher), 'Teacher dashboard.');
        }

        if ($student = Student::where('user_id', $user->id)->first()) {
            return $this->respondOk($this->studentDashboard($student), 'Student dashboard.');
        }

        if ($guardian = Guardian::where('user_id', $user->id)->first()) {
            return $this->respondOk($this->parentDashboard($guardian), 'Parent dashboard.');
        }

        return $this->respondOk(['role' => 'none'], 'No education dashboard for this account.');
    }

    protected function adminDashboard(): array
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $todays = Attendance::where('date', $today)->get();

        return [
            'role'     => 'admin',
            'students' => Student::where('status', 'active')->count(),
            'teachers' => Teacher::where('status', 'active')->count(),
            'classes'  => EducationClass::count(),
            'attendance_today' => [
                'present' => $todays->where('status', 'present')->count(),
                'absent'  => $todays->where('status', 'absent')->count(),
                'total'   => $todays->count(),
            ],
            'fees' => [
                'collected_this_month' => round((float) Payment::whereDate('paid_at', '>=', $monthStart)->sum('amount'), 2),
                'outstanding'          => round(StudentFee::whereIn('status', ['pending', 'partial'])->get()->sum(fn ($f) => $f->balance()), 2),
            ],
            'upcoming_exams' => Exam::whereIn('status', [Exam::STATUS_SCHEDULED, Exam::STATUS_PUBLISHED])
                ->whereNotNull('starts_on')->whereDate('starts_on', '>=', $today)->count(),
        ];
    }

    protected function teacherDashboard(Teacher $teacher): array
    {
        $today = now()->toDateString();
        $classes = EducationClass::where('teacher_id', $teacher->id)->withCount('students')->get();

        $assignmentIds = Assignment::where('teacher_id', $teacher->id)->pluck('id');

        return [
            'role'             => 'teacher',
            'assigned_classes' => ClassResource::collection($classes),
            'today_attendance' => $classes->map(fn ($c) => [
                'class_id'     => $c->id,
                'class'        => $c->name,
                'roster'       => $c->students_count,
                'marked_today' => Attendance::where('education_class_id', $c->id)->where('date', $today)->count(),
            ])->values(),
            'pending_grading'  => AssignmentSubmission::whereIn('assignment_id', $assignmentIds)
                ->where('status', AssignmentSubmission::STATUS_SUBMITTED)->count(),
        ];
    }

    protected function studentDashboard(Student $student): array
    {
        $today = now()->toDateString();

        $upcomingExams = $student->education_class_id
            ? Exam::where('education_class_id', $student->education_class_id)
                ->whereIn('status', [Exam::STATUS_SCHEDULED, Exam::STATUS_PUBLISHED])
                ->whereNotNull('starts_on')->whereDate('starts_on', '>=', $today)->count()
            : 0;

        $pendingAssignments = collect($this->assignmentsData($student))
            ->where('submission_status', 'not_submitted')->count();

        return [
            'role'                   => 'student',
            'attendance_percentage'  => $this->attendanceSummary(Attendance::where('student_id', $student->id)->get())['percentage'],
            'upcoming_exams'         => $upcomingExams,
            'pending_assignments'    => $pendingAssignments,
            'fees_due'               => $this->feesData($student)['due'],
        ];
    }

    protected function parentDashboard(Guardian $guardian): array
    {
        $children = $guardian->students()->get();

        return [
            'role'          => 'parent',
            'children_count' => $children->count(),
            'children'      => $children->map(fn ($c) => [
                'student_id'            => $c->id,
                'name'                  => $c->name,
                'attendance_percentage' => $this->attendanceSummary(Attendance::where('student_id', $c->id)->get())['percentage'],
                'fees_due'              => $this->feesData($c)['due'],
            ])->values(),
        ];
    }
}
