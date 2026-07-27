<?php

namespace App\Modules\Education\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Education\Http\Requests\TeacherRequest;
use App\Modules\Education\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(): View
    {
        return view('education.teachers.index', [
            'teachers' => Teacher::withCount('classes')->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('education.teachers.create', ['teacher' => new Teacher(['status' => 'active'])]);
    }

    public function store(TeacherRequest $request): RedirectResponse
    {
        Teacher::create($request->validated());

        return redirect()->route('education.teachers.index')->with('status', 'Teacher added.');
    }

    public function edit(Teacher $teacher): View
    {
        return view('education.teachers.edit', ['teacher' => $teacher]);
    }

    public function update(TeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $teacher->update($request->validated());

        return redirect()->route('education.teachers.index')->with('status', 'Teacher updated.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->delete();

        return redirect()->route('education.teachers.index')->with('status', 'Teacher removed.');
    }
}
