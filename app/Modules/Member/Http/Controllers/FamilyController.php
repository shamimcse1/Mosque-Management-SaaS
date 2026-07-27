<?php

namespace App\Modules\Member\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Member\Models\Family;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FamilyController extends Controller
{
    public function index(): View
    {
        return view('members.families.index', [
            'families' => Family::withCount('members')->orderBy('name')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Family::create($this->validated($request));

        return redirect()->route('members.families.index')->with('status', 'Family added.');
    }

    public function update(Request $request, Family $family): RedirectResponse
    {
        $family->update($this->validated($request));

        return redirect()->route('members.families.index')->with('status', 'Family updated.');
    }

    public function destroy(Family $family): RedirectResponse
    {
        $family->delete();

        return redirect()->route('members.families.index')->with('status', 'Family removed.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'head_name' => ['nullable', 'string', 'max:255'],
            'phone'     => ['nullable', 'string', 'max:40'],
            'address'   => ['nullable', 'string', 'max:500'],
        ]);
    }
}
