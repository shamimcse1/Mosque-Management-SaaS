<?php

/**
 * Prayer-time calculation methods. Each defines the sun-depression angles used
 * for Fajr and Isha (the other prayers are derived geometrically). These are
 * the widely-used standard conventions.
 *
 * isha may be an angle (degrees) or a fixed minutes-after-maghrib value
 * (['minutes' => 90]) as used by Umm al-Qura.
 */

return [
    'methods' => [
        'mwl'     => ['label' => 'Muslim World League',            'fajr' => 18.0, 'isha' => 17.0],
        'isna'    => ['label' => 'Islamic Society of North America','fajr' => 15.0, 'isha' => 15.0],
        'egypt'   => ['label' => 'Egyptian General Authority',     'fajr' => 19.5, 'isha' => 17.5],
        'makkah'  => ['label' => 'Umm al-Qura (Makkah)',           'fajr' => 18.5, 'isha' => ['minutes' => 90]],
        'karachi' => ['label' => 'Univ. of Islamic Sciences, Karachi', 'fajr' => 18.0, 'isha' => 18.0],
    ],

    'default_iqamah_offsets' => [
        'fajr' => 20, 'dhuhr' => 10, 'asr' => 10, 'maghrib' => 5, 'isha' => 10,
    ],
];
