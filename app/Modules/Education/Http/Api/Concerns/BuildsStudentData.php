<?php

namespace App\Modules\Education\Http\Api\Concerns;

use App\Modules\Education\Http\Api\Resources\AssignmentResource;
use App\Modules\Education\Http\Api\Resources\AttendanceResource;
use App\Modules\Education\Http\Api\Resources\StudentFeeResource;
use App\Modules\Education\Http\Api\Resources\TimetableResource;
use App\Modules\Education\Models\Assignment;
use App\Modules\Education\Models\AssignmentSubmission;
use App\Modules\Education\Models\Attendance;
use App\Modules\Education\Models\Exam;
use App\Modules\Education\Models\StudentFee;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\Timetable;

/**
 * Shared read-model builders for a single student, used by both the student
 * self-service portal and the parent (guardian) portal so the two surfaces
 * return identical shapes.
 */
trait BuildsStudentData
{
    protected function attendanceData(Student $student): array
    {
        $all = Attendance::where('student_id', $student->id)->get();
        $recent = Attendance::where('student_id', $student->id)->orderByDesc('date')->limit(30)->get();

        return [
            'summary' => $this->attendanceSummary($all),
            'recent'  => AttendanceResource::collection($recent),
        ];
    }

    protected function attendanceSummary($records): array
    {
        $total = $records->count();
        $present = $records->where('status', 'present')->count();
        $late = $records->where('status', 'late')->count();

        return [
            'total'      => $total,
            'present'    => $present,
            'absent'     => $records->where('status', 'absent')->count(),
            'late'       => $late,
            'leave'      => $records->where('status', 'leave')->count(),
            'percentage' => $total > 0 ? round(($present + $late) / $total * 100, 1) : 0.0,
        ];
    }

    /** Published exam results for the student, with per-exam aggregate + GPA. */
    protected function resultsData(Student $student): array
    {
        if (! $student->education_class_id) {
            return [];
        }

        $exams = Exam::where('education_class_id', $student->education_class_id)
            ->where('status', Exam::STATUS_PUBLISHED)
            ->latest()
            ->get();

        return $exams->map(function ($exam) use ($student) {
            $marks = $exam->marks()->where('student_id', $student->id)->with('subject')->get();
            $obtained = (float) $marks->sum('marks_obtained');
            $full = (int) $marks->sum('total_marks');

            return [
                'exam_id'    => $exam->id,
                'exam'       => $exam->name,
                'session'    => $exam->session,
                'subjects'   => $marks->map(fn ($m) => [
                    'subject' => $m->subject?->name,
                    'marks'   => (float) $m->marks_obtained,
                    'total'   => (int) $m->total_marks,
                    'grade'   => $m->grade,
                ])->values(),
                'total_obtained' => $obtained,
                'total_full'     => $full,
                'percentage'     => $full > 0 ? round($obtained / $full * 100, 2) : 0.0,
                'gpa'            => $marks->count() > 0 ? round($marks->avg('grade_point'), 2) : 0.0,
            ];
        })->values()->all();
    }

    protected function assignmentsData(Student $student): array
    {
        if (! $student->education_class_id) {
            return [];
        }

        $assignments = Assignment::where('education_class_id', $student->education_class_id)
            ->where('status', Assignment::STATUS_PUBLISHED)
            ->latest()
            ->get();

        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy('assignment_id');

        return $assignments->map(function ($a) use ($submissions) {
            $sub = $submissions->get($a->id);

            return [
                'assignment'        => new AssignmentResource($a),
                'submission_status' => $sub?->status ?? 'not_submitted',
                'marks'             => $sub?->marks,
            ];
        })->values()->all();
    }

    protected function feesData(Student $student): array
    {
        $fees = StudentFee::where('student_id', $student->id)->get();

        return [
            'total'   => round((float) $fees->sum('amount'), 2),
            'paid'    => round($fees->sum(fn ($f) => $f->paidAmount()), 2),
            'due'     => round($fees->sum(fn ($f) => $f->balance()), 2),
            'fees'    => StudentFeeResource::collection($fees),
        ];
    }

    protected function timetableData(Student $student): array
    {
        if (! $student->education_class_id) {
            return [];
        }

        $entries = Timetable::where('education_class_id', $student->education_class_id)
            ->with(['subject', 'teacher'])
            ->get()
            ->sortBy(fn ($t) => array_search($t->day, Timetable::DAYS).$t->start_time)
            ->values();

        return TimetableResource::collection($entries)->resolve();
    }
}
