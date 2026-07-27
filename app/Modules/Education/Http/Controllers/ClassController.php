<?php

namespace App\Modules\Education\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Education\Http\Requests\ClassRequest;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(): View
    {
        return view('education.classes.index', [
            'classes' => EducationClass::with('teacher')->withCount('students')->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('education.classes.create', [
            'class'    => new EducationClass(['status' => 'active']),
            'teachers' => Teacher::orderBy('name')->get(),
        ]);
    }

    public function store(ClassRequest $request): RedirectResponse
    {
        $class = EducationClass::create($request->validated());

        return redirect()->route('education.classes.show', $class)->with('status', 'Class created.');
    }

    public function show(EducationClass $class): View
    {
        $class->load(['teacher', 'students', 'exams' => fn ($q) => $q->latest('held_on')]);

        return view('education.classes.show', ['class' => $class]);
    }

    public function edit(EducationClass $class): View
    {
        return view('education.classes.edit', [
            'class'    => $class,
            'teachers' => Teacher::orderBy('name')->get(),
        ]);
    }

    public function update(ClassRequest $request, EducationClass $class): RedirectResponse
    {
        $class->update($request->validated());

        return redirect()->route('education.classes.show', $class)->with('status', 'Class updated.');
    }

    public function destroy(EducationClass $class): RedirectResponse
    {
        $class->delete();

        return redirect()->route('education.classes.index')->with('status', 'Class removed.');
    }
}
