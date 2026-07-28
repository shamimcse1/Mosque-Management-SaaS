<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Concerns\BuildsStudentData;
use App\Modules\Education\Http\Api\Resources\ClassResource;
use App\Modules\Education\Models\Admission;
use App\Modules\Education\Models\Assignment;
use App\Modules\Education\Models\AssignmentSubmission;
use App\Modules\Education\Models\Attendance;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Exam;
use App\Modules\Education\Models\Guardian;
use App\Modules\Education\Models\Message;
use App\Modules\Education\Models\Payment;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\StudentFee;
use App\Modules\Education\Models\Teacher;
use App\Modules\Education\Models\Timetable;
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
            'pending_admissions' => Admission::where('status', Admission::STATUS_PENDING)->count(),
        ];
    }

    protected function teacherDashboard(Teacher $teacher): array
    {
        $today = now()->toDateString();
        $classes = EducationClass::where('teacher_id', $teacher->id)->withCount('students')->get();
        $classIds = $classes->pluck('id');

        $assignmentIds = Assignment::where('teacher_id', $teacher->id)->pluck('id');

        return [
            'role'             => 'teacher',
            'assigned_classes' => ClassResource::collection($classes),
            'students'         => Student::whereIn('education_class_id', $classIds)->where('status', 'active')->count(),
            'today_attendance' => $classes->map(fn ($c) => [
                'class_id'     => $c->id,
                'class'        => $c->name,
                'roster'       => $c->students_count,
                'marked_today' => Attendance::where('education_class_id', $c->id)->where('date', $today)->count(),
            ])->values(),
            'pending_grading'  => AssignmentSubmission::whereIn('assignment_id', $assignmentIds)
                ->where('status', AssignmentSubmission::STATUS_SUBMITTED)->count(),
            'recent_submissions' => AssignmentSubmission::whereIn('assignment_id', $assignmentIds)
                ->where('status', AssignmentSubmission::STATUS_SUBMITTED)
                ->with(['student:id,name', 'assignment:id,title'])
                ->latest('submitted_at')->limit(5)->get()
                ->map(fn ($s) => [
                    'student'    => $s->student?->name,
                    'assignment' => $s->assignment?->title,
                ])->values(),
            'upcoming_exams'  => Exam::whereIn('education_class_id', $classIds)
                ->whereIn('status', [Exam::STATUS_SCHEDULED, Exam::STATUS_PUBLISHED])
                ->whereNotNull('starts_on')->whereDate('starts_on', '>=', $today)->count(),
            'unread_messages' => $this->unread($teacher->user_id),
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

        $todayName = strtolower(now()->format('l'));
        $todayTimetable = $student->education_class_id
            ? Timetable::where('education_class_id', $student->education_class_id)
                ->where('day', $todayName)->with('subject:id,name')->orderBy('start_time')->get()
                ->map(fn ($t) => [
                    'subject' => $t->subject?->name,
                    'start'   => substr((string) $t->start_time, 0, 5),
                    'end'     => substr((string) $t->end_time, 0, 5),
                    'room'    => $t->room,
                ])->values()
            : collect();

        return [
            'role'                   => 'student',
            'attendance_percentage'  => $this->attendanceSummary(Attendance::where('student_id', $student->id)->get())['percentage'],
            'upcoming_exams'         => $upcomingExams,
            'pending_assignments'    => $pendingAssignments,
            'fees_due'               => $this->feesData($student)['due'],
            'today_timetable'        => $todayTimetable,
            'recent_results'         => collect($this->resultsData($student))->take(2)
                ->map(fn ($r) => ['exam' => $r['exam'], 'gpa' => $r['gpa'], 'percentage' => $r['percentage']])->values(),
            'unread_messages'        => $this->unread($student->user_id),
        ];
    }

    protected function parentDashboard(Guardian $guardian): array
    {
        $children = $guardian->students()->get();

        return [
            'role'          => 'parent',
            'children_count' => $children->count(),
            'unread_messages' => $this->unread($guardian->user_id),
            'children'      => $children->map(fn ($c) => [
                'student_id'            => $c->id,
                'name'                  => $c->name,
                'attendance_percentage' => $this->attendanceSummary(Attendance::where('student_id', $c->id)->get())['percentage'],
                'fees_due'              => $this->feesData($c)['due'],
                'pending_assignments'   => collect($this->assignmentsData($c))
                    ->where('submission_status', 'not_submitted')->count(),
            ])->values(),
        ];
    }

    /** Unread inbox count for a linked login account (0 when unlinked). */
    protected function unread(?int $userId): int
    {
        return $userId
            ? Message::where('recipient_id', $userId)->whereNull('read_at')->count()
            : 0;
    }
}
