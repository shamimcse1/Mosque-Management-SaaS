<?php

namespace App\Modules\Prayer\Support;

use IntlDateFormatter;
use Illuminate\Support\Carbon;

/**
 * Converts Gregorian dates to Hijri (Umm al-Qura) strings via ext-intl/ICU.
 * Falls back gracefully to an empty string if intl is unavailable.
 */
class HijriDate
{
    public static function format(Carbon $date, string $timezone = 'UTC'): string
    {
        if (! extension_loaded('intl')) {
            return '';
        }

        $formatter = new IntlDateFormatter(
            'en_US@calendar=islamic-umalqura',
            IntlDateFormatter::LONG,
            IntlDateFormatter::NONE,
            $timezone,
            IntlDateFormatter::TRADITIONAL
        );

        return (string) $formatter->format($date);
    }
}
