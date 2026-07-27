<?php

namespace App\Modules\Prayer\Services;

use Illuminate\Support\Carbon;

/**
 * Self-contained (offline) prayer-time calculator using the standard solar
 * geometry shared by PrayTimes / Aladhan. No external API — deterministic and
 * unit-testable. Given a date, latitude, longitude and a method's Fajr/Isha
 * angles, it returns the five prayer times (plus sunrise).
 *
 * This is the "auto" source; manual overrides are layered on top by
 * PrayerSchedule. Accuracy is within ~1 minute for populated latitudes, which
 * is ample for a schedule that admins can fine-tune per day.
 */
class PrayerTimeCalculator
{
    /**
     * @param  array{fajr: float, isha: float|array{minutes:int}}  $method  angles (deg) or fixed Isha minutes
     * @return array<string,string>  prayer => 'HH:MM' (fajr, sunrise, dhuhr, asr, maghrib, isha)
     */
    public function calculate(Carbon $date, float $lat, float $lng, array $method, int $asrFactor = 1): array
    {
        $tz = $date->getOffset() / 3600; // hours from UTC for this date/zone

        [$decl, $eqt] = $this->sunPosition($this->julian($date));

        // Solar noon in local clock time.
        $dhuhr = 12 + $tz - $lng / 15 - $eqt;

        $fajr    = $dhuhr - $this->hourAngle($method['fajr'], $lat, $decl);
        $sunrise = $dhuhr - $this->hourAngle(0.833, $lat, $decl);
        $maghrib = $dhuhr + $this->hourAngle(0.833, $lat, $decl);
        $asr     = $dhuhr + $this->asrHourAngle($asrFactor, $lat, $decl);

        $isha = is_array($method['isha'])
            ? $maghrib + $method['isha']['minutes'] / 60
            : $dhuhr + $this->hourAngle($method['isha'], $lat, $decl);

        return [
            'fajr'    => $this->toTime($fajr),
            'sunrise' => $this->toTime($sunrise),
            'dhuhr'   => $this->toTime($dhuhr),
            'asr'     => $this->toTime($asr),
            'maghrib' => $this->toTime($maghrib),
            'isha'    => $this->toTime($isha),
        ];
    }

    /** Julian day number for 00:00 of the given date. */
    protected function julian(Carbon $date): float
    {
        $y = (int) $date->year;
        $m = (int) $date->month;
        $d = (int) $date->day;

        if ($m <= 2) {
            $y -= 1;
            $m += 12;
        }

        $a = floor($y / 100);
        $b = 2 - $a + floor($a / 4);

        return floor(365.25 * ($y + 4716)) + floor(30.6001 * ($m + 1)) + $d + $b - 1524.5;
    }

    /**
     * Sun declination (deg) and equation of time (hours) for a Julian day.
     *
     * @return array{0: float, 1: float}
     */
    protected function sunPosition(float $jd): array
    {
        $d = $jd - 2451545.0;

        $g = $this->fixAngle(357.529 + 0.98560028 * $d);
        $q = $this->fixAngle(280.459 + 0.98564736 * $d);
        $l = $this->fixAngle($q + 1.915 * $this->dsin($g) + 0.020 * $this->dsin(2 * $g));

        $e = 23.439 - 0.00000036 * $d;

        $decl = $this->darcsin($this->dsin($e) * $this->dsin($l));
        $ra = $this->darctan2($this->dcos($e) * $this->dsin($l), $this->dcos($l)) / 15;
        $ra = $this->fixHour($ra);

        $eqt = $q / 15 - $ra;

        return [$decl, $eqt];
    }

    /** Hour angle (hours) for the sun at a given depression angle below horizon. */
    protected function hourAngle(float $depression, float $lat, float $decl): float
    {
        $x = (-$this->dsin($depression) - $this->dsin($lat) * $this->dsin($decl))
            / ($this->dcos($lat) * $this->dcos($decl));

        return $this->darccos($x) / 15;
    }

    /** Hour angle (hours) for Asr, using the shadow factor (1 Shafi, 2 Hanafi). */
    protected function asrHourAngle(int $factor, float $lat, float $decl): float
    {
        $altitude = $this->darccot($factor + $this->dtan(abs($lat - $decl)));

        $x = ($this->dsin($altitude) - $this->dsin($lat) * $this->dsin($decl))
            / ($this->dcos($lat) * $this->dcos($decl));

        return $this->darccos($x) / 15;
    }

    protected function toTime(float $hours): string
    {
        $hours = fmod($hours + 24, 24);
        $h = (int) floor($hours);
        $m = (int) round(($hours - $h) * 60);

        if ($m === 60) {
            $m = 0;
            $h = ($h + 1) % 24;
        }

        return sprintf('%02d:%02d', $h, $m);
    }

    // --- degree-based trig helpers ---
    protected function dsin(float $d): float { return sin(deg2rad($d)); }
    protected function dcos(float $d): float { return cos(deg2rad($d)); }
    protected function dtan(float $d): float { return tan(deg2rad($d)); }
    protected function darcsin(float $x): float { return rad2deg(asin($x)); }
    protected function darccos(float $x): float { return rad2deg(acos(max(-1, min(1, $x)))); }
    protected function darctan2(float $y, float $x): float { return rad2deg(atan2($y, $x)); }
    protected function darccot(float $x): float { return rad2deg(atan2(1, $x)); }
    protected function fixAngle(float $a): float { return fmod(fmod($a, 360) + 360, 360); }
    protected function fixHour(float $h): float { return fmod(fmod($h, 24) + 24, 24); }
}
