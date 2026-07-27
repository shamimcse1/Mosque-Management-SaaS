<?php

namespace App\Modules\PublicSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PublicSite\Models\PrayerGuideStep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tenant-side editor for the public Prayer Guide steps (bilingual EN/BN).
 */
class PrayerGuideController extends Controller
{
    public function index(): View
    {
        return view('prayer-guide.index', [
            'steps'   => PrayerGuideStep::orderBy('sort_order')->orderBy('id')->get(),
            'figures' => PrayerGuideStep::FIGURES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort_order'] = $data['sort_order'] ?? ((int) PrayerGuideStep::max('sort_order') + 1);

        PrayerGuideStep::create($data);

        return back()->with('status', 'Step added.');
    }

    public function update(Request $request, PrayerGuideStep $step): RedirectResponse
    {
        $step->update($this->validated($request));

        return back()->with('status', 'Step updated.');
    }

    public function destroy(PrayerGuideStep $step): RedirectResponse
    {
        $step->delete();

        return back()->with('status', 'Step removed.');
    }

    /** Seed a copy of the standard steps so the mosque can edit from a starting point. */
    public function loadDefaults(): RedirectResponse
    {
        if (PrayerGuideStep::count() > 0) {
            return back()->with('status', 'Your guide already has steps — clear them first to reload the defaults.');
        }

        foreach (config('prayer_guide.steps') as $i => $s) {
            PrayerGuideStep::create([
                'figure'     => $s['fig'],
                'en_name'    => $s['en'],
                'bn_name'    => $s['bn'],
                'en_text'    => $s['en_text'],
                'bn_text'    => $s['bn_text'],
                'sort_order' => $i,
            ]);
        }

        return back()->with('status', 'Standard steps loaded — edit them to fit your mosque.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'figure'     => ['required', Rule::in(array_keys(PrayerGuideStep::FIGURES))],
            'en_name'    => ['nullable', 'string', 'max:120'],
            'bn_name'    => ['nullable', 'string', 'max:120'],
            'en_text'    => ['nullable', 'string', 'max:1000'],
            'bn_text'    => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
        ]);
    }
}
