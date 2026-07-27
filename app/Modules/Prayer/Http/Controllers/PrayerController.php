<?php

namespace App\Modules\Prayer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Prayer\Models\PrayerSetting;
use App\Modules\Prayer\Models\PrayerTimeOverride;
use App\Modules\Prayer\Services\PrayerSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrayerController extends Controller
{
    public function __construct(protected PrayerSchedule $scheduler) {}

    public function index(Request $request): View
    {
        $setting = $this->setting();
        $date = $request->date('date') ? Carbon::parse($request->date('date')) : Carbon::now($setting->timezone);

        return view('prayer.index', [
            'setting'  => $setting,
            'schedule' => $this->scheduler->forDate($setting, $date),
            'date'     => $date,
            'override' => PrayerTimeOverride::whereDate('date', $date->toDateString())->first(),
        ]);
    }

    public function editSettings(): View
    {
        return view('prayer.settings', [
            'setting' => $this->setting(),
            'methods' => config('prayer.methods'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'latitude'   => ['required', 'numeric', 'between:-90,90'],
            'longitude'  => ['required', 'numeric', 'between:-180,180'],
            'timezone'   => ['required', 'timezone'],
            'method'     => ['required', Rule::in(array_keys(config('prayer.methods')))],
            'asr_factor' => ['required', Rule::in([1, 2])],
            'jummah_time' => ['nullable', 'date_format:H:i'],
            'offsets'    => ['array'],
            'offsets.*'  => ['nullable', 'integer', 'min:0', 'max:120'],
        ]);

        $this->setting()->update([
            'latitude'       => $data['latitude'],
            'longitude'      => $data['longitude'],
            'timezone'       => $data['timezone'],
            'method'         => $data['method'],
            'asr_factor'     => $data['asr_factor'],
            'jummah_time'    => $data['jummah_time'] ?? null,
            'iqamah_offsets' => array_map(fn ($v) => (int) $v, $data['offsets'] ?? config('prayer.default_iqamah_offsets')),
        ]);

        return redirect()->route('prayer.settings')->with('status', 'Prayer settings saved.');
    }

    public function storeOverride(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date'    => ['required', 'date'],
            'fajr'    => ['nullable', 'date_format:H:i'],
            'dhuhr'   => ['nullable', 'date_format:H:i'],
            'asr'     => ['nullable', 'date_format:H:i'],
            'maghrib' => ['nullable', 'date_format:H:i'],
            'isha'    => ['nullable', 'date_format:H:i'],
        ]);

        // whereDate keeps lookups correct despite the stored date carrying a
        // zeroed time component.
        $override = PrayerTimeOverride::whereDate('date', $data['date'])->first()
            ?? new PrayerTimeOverride(['date' => $data['date']]);

        $override->fill(
            collect($data)->only(PrayerTimeOverride::PRAYERS)->map(fn ($v) => $v ?: null)->all()
        )->save();

        return redirect()->route('prayer.index', ['date' => $data['date']])
            ->with('status', 'Manual times saved for '.$data['date'].'.');
    }

    public function destroyOverride(Request $request): RedirectResponse
    {
        $date = $request->validate(['date' => ['required', 'date']])['date'];

        PrayerTimeOverride::whereDate('date', $date)->delete();

        return redirect()->route('prayer.index', ['date' => $date])
            ->with('status', 'Reverted to calculated times.');
    }

    protected function setting(): PrayerSetting
    {
        return PrayerSetting::firstOrCreate([], [
            'timezone'       => app('tenant.context')->get()?->timezone ?? 'Asia/Dhaka',
            'iqamah_offsets' => config('prayer.default_iqamah_offsets'),
        ]);
    }
}
