<?php

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Staff\Models\Staff;
use App\Modules\Staff\Models\StaffAttendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function store(Request $request, Staff $staff): RedirectResponse
    {
        $data = $request->validate([
            'date'   => ['required', 'date'],
            'status' => ['required', Rule::in(StaffAttendance::STATUSES)],
            'note'   => ['nullable', 'string', 'max:255'],
        ]);

        // One record per staff per day — updating re-marks the day.
        $staff->attendances()->updateOrCreate(
            ['date' => $data['date']],
            ['status' => $data['status'], 'note' => $data['note'] ?? null],
        );

        return redirect()->route('staff.show', $staff)->with('status', 'Attendance recorded.');
    }

    public function destroy(Staff $staff, StaffAttendance $attendance): RedirectResponse
    {
        abort_unless($attendance->staff_id === $staff->id, 404);

        $attendance->delete();

        return redirect()->route('staff.show', $staff)->with('status', 'Attendance removed.');
    }
}
