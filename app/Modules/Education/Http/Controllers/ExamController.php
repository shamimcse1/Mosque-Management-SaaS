<?php

namespace App\Modules\Education\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function store(Request $request, EducationClass $class): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'held_on'     => ['nullable', 'date'],
            'total_marks' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $class->exams()->create($data);

        return redirect()->route('education.classes.show', $class)->with('status', 'Exam added.');
    }

    public function destroy(EducationClass $class, Exam $exam): RedirectResponse
    {
        abort_unless($exam->education_class_id === $class->id, 404);

        $exam->delete();

        return redirect()->route('education.classes.show', $class)->with('status', 'Exam removed.');
    }
}
