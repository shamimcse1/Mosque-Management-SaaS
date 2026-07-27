<?php

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Staff\Models\Staff;
use App\Modules\Staff\Models\StaffSalary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalaryController extends Controller
{
    public function store(Request $request, Staff $staff): RedirectResponse
    {
        $data = $request->validate([
            'period'  => ['required', 'date_format:Y-m'],
            'amount'  => ['required', 'numeric', 'min:0.01'],
            'method'  => ['required', Rule::in(StaffSalary::METHODS)],
            'paid_at' => ['required', 'date'],
            'note'    => ['nullable', 'string', 'max:500'],
        ]);

        if ($staff->salaries()->where('period', $data['period'])->exists()) {
            throw ValidationException::withMessages([
                'period' => "Salary for {$data['period']} is already recorded.",
            ]);
        }

        $staff->salaries()->create($data);

        return redirect()->route('staff.show', $staff)->with('status', 'Salary payment recorded.');
    }

    public function destroy(Staff $staff, StaffSalary $salary): RedirectResponse
    {
        abort_unless($salary->staff_id === $staff->id, 404);

        $salary->delete();

        return redirect()->route('staff.show', $staff)->with('status', 'Salary payment removed.');
    }
}
