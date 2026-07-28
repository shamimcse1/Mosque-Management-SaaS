<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\AssignExamSubjectsRequest;
use App\Modules\Education\Http\Api\Requests\EnterMarksRequest;
use App\Modules\Education\Http\Api\Requests\ExamApiRequest;
use App\Modules\Education\Http\Api\Resources\ExamResource;
use App\Modules\Education\Models\Exam;
use App\Modules\Education\Models\ExamMark;
use App\Modules\Education\Models\ExamResult;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ExamApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $exams = Exam::query()
            ->when($request->input('class_id'), fn ($q, $id) => $q->where('education_class_id', $id))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('session'), fn ($q, $s) => $q->where('session', $s))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return $this->respondPaginated($exams, ExamResource::collection($exams), 'Exams retrieved.');
    }

    public function store(ExamApiRequest $request): JsonResponse
    {
        $exam = Exam::create($request->validated() + [
            'total_marks' => $request->input('total_marks', 100),
            'status'      => $request->input('status', Exam::STATUS_DRAFT),
        ]);

        return $this->respondCreated(new ExamResource($exam), 'Exam created successfully.');
    }

    public function show(Exam $exam): JsonResponse
    {
        return $this->respondOk(new ExamResource($exam->load('subjects')), 'Exam retrieved.');
    }

    public function update(ExamApiRequest $request, Exam $exam): JsonResponse
    {
        $exam->update($request->validated());

        return $this->respondOk(new ExamResource($exam->load('subjects')), 'Exam updated successfully.');
    }

    public function destroy(Exam $exam): JsonResponse
    {
        $exam->delete();

        return $this->respondNoContent('Exam deleted.');
    }

    /** PUT /exams/{exam}/subjects — set exam papers with per-subject schedule + totals. */
    public function syncSubjects(AssignExamSubjectsRequest $request, Exam $exam): JsonResponse
    {
        $tenantId = app('tenant.context')->id();

        $payload = collect($request->validated()['subjects'])
            ->mapWithKeys(fn ($row) => [
                $row['subject_id'] => [
                    'tenant_id'   => $tenantId,
                    'exam_date'   => $row['exam_date'] ?? null,
                    'total_marks' => $row['total_marks'] ?? 100,
                    'pass_marks'  => $row['pass_marks'] ?? null,
                ],
            ])
            ->all();

        $exam->subjects()->sync($payload);

        return $this->respondOk(new ExamResource($exam->load('subjects')), 'Exam subjects updated.');
    }

    /** POST /exams/{exam}/publish */
    public function publish(Exam $exam): JsonResponse
    {
        $exam->update(['status' => Exam::STATUS_PUBLISHED]);

        return $this->respondOk(new ExamResource($exam), 'Exam results published.');
    }

    /**
     * PUT /exams/{exam}/subjects/{subject}/marks — enter marks for one subject.
     * Auto-computes grade + grade point from the percentage.
     */
    public function enterMarks(EnterMarksRequest $request, Exam $exam, Subject $subject): JsonResponse
    {
        $pivot = $exam->subjects()->where('subjects.id', $subject->id)->first();
        $total = $pivot?->pivot->total_marks ?? $exam->total_marks ?? 100;

        $saved = collect($request->validated()['entries'])->map(function ($entry) use ($exam, $subject, $total) {
            $marks = (float) $entry['marks_obtained'];
            $percent = $total > 0 ? ($marks / $total) * 100 : 0;

            return ExamMark::updateOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $entry['student_id'], 'subject_id' => $subject->id],
                [
                    'marks_obtained' => $marks,
                    'total_marks'    => $total,
                    'grade'          => ExamResult::gradeFor($percent),
                    'grade_point'    => ExamResult::pointFor($percent),
                ]
            );
        });

        return $this->respondOk(['saved' => $saved->count()], 'Marks saved.');
    }

    /** GET /exams/{exam}/results — every student's aggregated result for the exam. */
    public function results(Exam $exam): JsonResponse
    {
        $byStudent = $exam->marks()->with(['student', 'subject'])->get()->groupBy('student_id');

        $rows = $byStudent->map(function ($marks) {
            $student = $marks->first()->student;

            return ['student_id' => $student?->id, 'name' => $student?->name] + $this->aggregate($marks);
        })->values();

        return $this->respondOk(['exam' => new ExamResource($exam), 'rows' => $rows], 'Exam results retrieved.');
    }

    /** GET /students/{student}/exams/{exam}/report-card */
    public function reportCard(Student $student, Exam $exam): JsonResponse
    {
        $marks = $exam->marks()->where('student_id', $student->id)->with('subject')->get();

        return $this->respondOk([
            'student' => ['id' => $student->id, 'name' => $student->name, 'registration_no' => $student->registration_no],
            'exam'    => ['id' => $exam->id, 'name' => $exam->name, 'session' => $exam->session, 'published' => $exam->status === Exam::STATUS_PUBLISHED],
            'subjects' => $marks->map(fn ($m) => [
                'subject_id'     => $m->subject_id,
                'subject'        => $m->subject?->name,
                'marks_obtained' => (float) $m->marks_obtained,
                'total_marks'    => (int) $m->total_marks,
                'grade'          => $m->grade,
                'grade_point'    => (float) $m->grade_point,
            ])->values(),
        ] + $this->aggregate($marks), 'Report card generated.');
    }

    /** Aggregate a set of ExamMark rows into totals, percentage, GPA and grade. */
    protected function aggregate($marks): array
    {
        $obtained = (float) $marks->sum('marks_obtained');
        $full = (int) $marks->sum('total_marks');
        $percent = $full > 0 ? round($obtained / $full * 100, 2) : 0.0;
        $gpa = $marks->count() > 0 ? round($marks->avg('grade_point'), 2) : 0.0;

        return [
            'total_obtained' => $obtained,
            'total_full'     => $full,
            'percentage'     => $percent,
            'gpa'            => $gpa,
            'grade'          => ExamResult::gradeFor($percent),
        ];
    }
}
