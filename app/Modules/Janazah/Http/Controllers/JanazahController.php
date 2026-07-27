<?php

namespace App\Modules\Janazah\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Janazah\Http\Requests\JanazahRequest;
use App\Modules\Janazah\Models\JanazahRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JanazahController extends Controller
{
    public function index(): View
    {
        return view('janazah.index', [
            'records' => JanazahRecord::latest('date_of_death')->paginate(15),
        ]);
    }

    public function guide(): View
    {
        return view('janazah.guide');
    }

    public function create(): View
    {
        return view('janazah.create', ['record' => new JanazahRecord(['status' => 'pending', 'date_of_death' => now()])]);
    }

    public function store(JanazahRequest $request): RedirectResponse
    {
        JanazahRecord::create($request->validated());

        return redirect()->route('janazah.index')->with('status', 'Janazah record added.');
    }

    public function edit(JanazahRecord $janazah): View
    {
        return view('janazah.edit', ['record' => $janazah]);
    }

    public function update(JanazahRequest $request, JanazahRecord $janazah): RedirectResponse
    {
        $janazah->update($request->validated());

        return redirect()->route('janazah.index')->with('status', 'Janazah record updated.');
    }

    public function destroy(JanazahRecord $janazah): RedirectResponse
    {
        $janazah->delete();

        return redirect()->route('janazah.index')->with('status', 'Janazah record removed.');
    }
}
