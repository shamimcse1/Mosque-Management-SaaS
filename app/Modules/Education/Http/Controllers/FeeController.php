<?php

namespace App\Modules\Education\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Education\Models\FeePayment;
use App\Modules\Education\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FeeController extends Controller
{
    public function store(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'period'  => ['required', 'date_format:Y-m'],
            'amount'  => ['required', 'numeric', 'min:0.01'],
            'method'  => ['required', Rule::in(FeePayment::METHODS)],
            'paid_at' => ['required', 'date'],
        ]);

        if ($student->fees()->where('period', $data['period'])->exists()) {
            throw ValidationException::withMessages(['period' => "Fee for {$data['period']} is already recorded."]);
        }

        $student->fees()->create($data);

        return redirect()->route('education.students.show', $student)->with('status', 'Fee recorded.');
    }

    public function destroy(Student $student, FeePayment $fee): RedirectResponse
    {
        abort_unless($fee->student_id === $student->id, 404);

        $fee->delete();

        return redirect()->route('education.students.show', $student)->with('status', 'Fee removed.');
    }
}
