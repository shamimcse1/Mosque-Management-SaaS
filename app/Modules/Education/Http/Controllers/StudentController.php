<?php

namespace App\Modules\Education\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Education\Http\Requests\StudentRequest;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = Student::query()
            ->with('educationClass')
            ->when($request->integer('class'), fn ($q, $id) => $q->where('education_class_id', $id))
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('education.students.index', [
            'students' => $students,
            'classes'  => EducationClass::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('education.students.create', [
            'student' => new Student(['status' => 'active']),
            'classes' => EducationClass::orderBy('name')->get(),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $student = Student::create($request->validated());

        return redirect()->route('education.students.show', $student)->with('status', 'Student enrolled.');
    }

    public function show(Student $student): View
    {
        $student->load([
            'educationClass',
            'fees' => fn ($q) => $q->latest('paid_at'),
            'results.exam',
        ]);

        return view('education.students.show', ['student' => $student]);
    }

    public function edit(Student $student): View
    {
        return view('education.students.edit', [
            'student' => $student,
            'classes' => EducationClass::orderBy('name')->get(),
        ]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        return redirect()->route('education.students.show', $student)->with('status', 'Student updated.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()->route('education.students.index')->with('status', 'Student removed.');
    }
}
