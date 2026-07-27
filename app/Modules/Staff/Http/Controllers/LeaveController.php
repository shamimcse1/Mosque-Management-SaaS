<?php

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Staff\Models\Staff;
use App\Modules\Staff\Models\StaffLeave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    public function store(Request $request, Staff $staff): RedirectResponse
    {
        $data = $request->validate([
            'type'       => ['required', Rule::in(StaffLeave::TYPES)],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'reason'     => ['nullable', 'string', 'max:500'],
        ]);

        $staff->leaves()->create($data + ['status' => 'pending']);

        return redirect()->route('staff.show', $staff)->with('status', 'Leave request added.');
    }

    public function approve(Staff $staff, StaffLeave $leave): RedirectResponse
    {
        $this->transition($staff, $leave, 'approved');

        return redirect()->route('staff.show', $staff)->with('status', 'Leave approved.');
    }

    public function reject(Staff $staff, StaffLeave $leave): RedirectResponse
    {
        $this->transition($staff, $leave, 'rejected');

        return redirect()->route('staff.show', $staff)->with('status', 'Leave rejected.');
    }

    public function destroy(Staff $staff, StaffLeave $leave): RedirectResponse
    {
        abort_unless($leave->staff_id === $staff->id, 404);

        $leave->delete();

        return redirect()->route('staff.show', $staff)->with('status', 'Leave removed.');
    }

    protected function transition(Staff $staff, StaffLeave $leave, string $status): void
    {
        abort_unless($leave->staff_id === $staff->id, 404);

        $leave->update(['status' => $status]);
    }
}
