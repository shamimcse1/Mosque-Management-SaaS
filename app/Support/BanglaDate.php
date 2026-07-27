<?php

namespace App\Support;

use IntlDateFormatter;
use Illuminate\Support\Carbon;

/**
 * Formats a Gregorian date in the Bengali (bn_BD) locale — Bengali month names
 * and numerals, e.g. "১ জুন, ২০২৬". This is the Gregorian date re-rendered in
 * Bangla, not a Bengali-calendar (Bangabda) conversion.
 *
 * Falls back gracefully to an empty string if ext-intl is unavailable.
 */
class BanglaDate
{
    public static function format(Carbon $date, string $timezone = 'UTC'): string
    {
        if (! extension_loaded('intl')) {
            return '';
        }

        $formatter = new IntlDateFormatter(
            'bn_BD',
            IntlDateFormatter::LONG,
            IntlDateFormatter::NONE,
            $timezone,
            IntlDateFormatter::GREGORIAN
        );

        return (string) $formatter->format($date);
    }
}
