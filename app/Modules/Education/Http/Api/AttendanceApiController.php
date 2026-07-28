<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\MarkAttendanceRequest;
use App\Modules\Education\Http\Api\Resources\AttendanceResource;
use App\Modules\Education\Models\Attendance;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceApiController extends ApiController
{
    /**
     * POST /classes/{class}/attendance — mark (or re-mark) a class for a day.
     * Idempotent per student+class+date.
     */
    public function mark(MarkAttendanceRequest $request, EducationClass $class): JsonResponse
    {
        $data = $request->validated();
        $userId = $request->user()?->id;
        $date = Carbon::parse($data['date'])->toDateString();

        $records = collect($data['entries'])->map(function ($entry) use ($class, $data, $date, $userId) {
            return Attendance::updateOrCreate(
                [
                    'student_id'         => $entry['student_id'],
                    'education_class_id' => $class->id,
                    'date'               => $date,
                ],
                [
                    'section_id' => $data['section_id'] ?? null,
                    'status'     => $entry['status'],
                    'note'       => $entry['note'] ?? null,
                    'marked_by'  => $userId,
                ]
            );
        });

        return $this->respondOk(AttendanceResource::collection($records), 'Attendance saved.');
    }

    /** GET /classes/{class}/attendance?date=YYYY-MM-DD — daily register for a class. */
    public function forClass(Request $request, EducationClass $class): JsonResponse
    {
        $date = Carbon::parse($request->input('date', now()->toDateString()))->toDateString();

        $records = Attendance::where('education_class_id', $class->id)
            ->where('date', $date)
            ->with('student')
            ->get();

        return $this->respondOk([
            'date'    => $date,
            'summary' => $this->summarize($records),
            'records' => AttendanceResource::collection($records),
        ], 'Class attendance retrieved.');
    }

    /** GET /students/{student}/attendance?from=&to= — history + percentage. */
    public function forStudent(Request $request, Student $student): JsonResponse
    {
        $records = Attendance::where('student_id', $student->id)
            ->when($request->input('from'), fn ($q, $d) => $q->where('date', '>=', Carbon::parse($d)->toDateString()))
            ->when($request->input('to'), fn ($q, $d) => $q->where('date', '<=', Carbon::parse($d)->toDateString()))
            ->orderByDesc('date')
            ->get();

        return $this->respondOk([
            'summary' => $this->summarize($records),
            'records' => AttendanceResource::collection($records),
        ], 'Student attendance retrieved.');
    }

    /** GET /classes/{class}/attendance/report?month=YYYY-MM — monthly per-student summary. */
    public function monthlyReport(Request $request, EducationClass $class): JsonResponse
    {
        $month = $request->input('month', now()->format('Y-m'));
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $records = Attendance::where('education_class_id', $class->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->with('student')
            ->get()
            ->groupBy('student_id');

        $rows = $records->map(function ($group) {
            $student = $group->first()->student;
            $summary = $this->summarize($group);

            return [
                'student_id' => $student?->id,
                'name'       => $student?->name,
            ] + $summary;
        })->values();

        return $this->respondOk([
            'month' => $start->format('Y-m'),
            'rows'  => $rows,
        ], 'Monthly attendance report.');
    }

    /** Count by status + attendance percentage for a set of records. */
    protected function summarize($records): array
    {
        $total = $records->count();
        $counts = [
            'present' => $records->where('status', Attendance::STATUS_PRESENT)->count(),
            'absent'  => $records->where('status', Attendance::STATUS_ABSENT)->count(),
            'late'    => $records->where('status', Attendance::STATUS_LATE)->count(),
            'leave'   => $records->where('status', Attendance::STATUS_LEAVE)->count(),
        ];
        $attended = $counts['present'] + $counts['late'];

        return $counts + [
            'total'      => $total,
            'percentage' => $total > 0 ? round($attended / $total * 100, 1) : 0.0,
        ];
    }
}
