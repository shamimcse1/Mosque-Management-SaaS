<?php

namespace App\Modules\Prayer\Services;

use App\Modules\Prayer\Models\PrayerSetting;
use App\Modules\Prayer\Models\PrayerTimeOverride;
use App\Modules\Prayer\Support\HijriDate;
use Illuminate\Support\Carbon;

/**
 * Builds the effective daily prayer schedule for the active tenant:
 *   effective Azan time = manual override (if any) ELSE calculated,
 *   Iqamah time = Azan + the prayer's configured offset.
 *
 * This is the single source the UI reads — it hides whether a time came from
 * the calculator or a manual override.
 */
class PrayerSchedule
{
    /** Prayers that have an Iqamah (sunrise excluded). */
    public const PRAYERS = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'];

    public function __construct(protected PrayerTimeCalculator $calculator) {}

    public function forDate(PrayerSetting $setting, Carbon $date): array
    {
        $tz = $setting->timezone;
        $date = $date->copy()->setTimezone($tz);

        $calculated = $this->calculator->calculate(
            $date, $setting->latitude, $setting->longitude, $setting->methodConfig(), $setting->asr_factor
        );

        $override = PrayerTimeOverride::whereDate('date', $date->toDateString())->first();
        $offsets = $setting->offsets();

        $prayers = [];
        foreach (self::PRAYERS as $name) {
            $manual = $override?->{$name};
            $azan = $this->at($date, $manual ?: $calculated[$name], $tz);

            $prayers[$name] = [
                'azan'   => $azan,
                'iqamah' => (clone $azan)->addMinutes((int) ($offsets[$name] ?? 0)),
                'source' => $manual ? 'manual' : 'auto',
            ];
        }

        return [
            'date'    => $date,
            'hijri'   => HijriDate::format($date, $tz),
            'sunrise' => $this->at($date, $calculated['sunrise'], $tz),
            'prayers' => $prayers,
            'jummah'  => $setting->jummah_time
                ? $this->at($date, substr((string) $setting->jummah_time, 0, 5), $tz)
                : null,
        ];
    }

    protected function at(Carbon $date, string $time, string $tz): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', $date->format('Y-m-d').' '.substr($time, 0, 5), $tz);
    }
}
