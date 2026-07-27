<?php

namespace App\Modules\Education\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Education\Models\Exam;
use App\Modules\Education\Models\ExamResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Marks entry for an exam. Lists the class roster and upserts one result per
 * student, auto-computing the letter grade from the percentage.
 */
class ResultController extends Controller
{
    public function edit(Exam $exam): View
    {
        $exam->load('educationClass.students', 'results');
        $existing = $exam->results->keyBy('student_id');

        return view('education.results.edit', [
            'exam'     => $exam,
            'students' => $exam->educationClass->students,
            'existing' => $existing,
        ]);
    }

    public function store(Request $request, Exam $exam): RedirectResponse
    {
        $data = $request->validate([
            'marks'        => ['array'],
            'marks.*'      => ['nullable', 'numeric', 'min:0', "max:{$exam->total_marks}"],
        ]);

        foreach ($data['marks'] ?? [] as $studentId => $marks) {
            if ($marks === null || $marks === '') {
                continue;
            }

            $percent = $exam->total_marks > 0 ? ($marks / $exam->total_marks) * 100 : 0;

            ExamResult::updateOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $studentId],
                ['marks_obtained' => $marks, 'grade' => ExamResult::gradeFor($percent)],
            );
        }

        return redirect()->route('education.classes.show', $exam->education_class_id)
            ->with('status', 'Results saved.');
    }
}
