<?php

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Entitlement\Services\Entitlements;
use App\Modules\Staff\Http\Requests\StaffRequest;
use App\Modules\Staff\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(protected Entitlements $entitlements) {}

    public function index(Request $request): View
    {
        $staff = Staff::query()
            ->when($request->string('q')->toString(), fn ($qy, $term) =>
                $qy->where('name', 'like', "%{$term}%")->orWhere('designation', 'like', "%{$term}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('staff.index', [
            'staff' => $staff,
            'used'  => Staff::count(),
            'limit' => $this->entitlements->quota('staff'),
        ]);
    }

    public function create(): View
    {
        $this->ensureQuota();

        return view('staff.create', ['staff' => new Staff(['status' => Staff::STATUS_ACTIVE])]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $this->ensureQuota();

        $staff = Staff::create($request->validated());

        return redirect()->route('staff.show', $staff)->with('status', 'Staff member added.');
    }

    public function show(Staff $staff): View
    {
        $staff->load([
            'salaries' => fn ($q) => $q->latest('paid_at'),
            'leaves' => fn ($q) => $q->latest('start_date'),
            'attendances' => fn ($q) => $q->latest('date')->limit(30),
        ]);

        return view('staff.show', ['staff' => $staff]);
    }

    public function edit(Staff $staff): View
    {
        return view('staff.edit', ['staff' => $staff]);
    }

    public function update(StaffRequest $request, Staff $staff): RedirectResponse
    {
        $staff->update($request->validated());

        return redirect()->route('staff.show', $staff)->with('status', 'Staff member updated.');
    }

    public function destroy(Staff $staff): RedirectResponse
    {
        $staff->delete();

        return redirect()->route('staff.index')->with('status', 'Staff member removed.');
    }

    /** Enforce the plan's staff quota. */
    protected function ensureQuota(): void
    {
        abort_unless(
            $this->entitlements->withinQuota('staff', Staff::count()),
            403,
            'You have reached the staff limit for your plan.'
        );
    }
}
