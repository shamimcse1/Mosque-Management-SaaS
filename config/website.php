<?php

/**
 * PUBLIC WEBSITE SECTION REGISTRY
 * -----------------------------------------------------------------------------
 * The sections a mosque can show or hide on its public website. This file holds
 * the labels + defaults; per-tenant on/off overrides live in the JSON column
 * `tenants.website_sections`. The `donate` section is stored in the dedicated
 * `tenants.donate_public_visible` column for backward-compat — Tenant::showsSection()
 * bridges both so callers use one API.
 *
 * To add a new toggle-able public section: add a key here, gate its route/link
 * with `$tenant->showsSection('<key>')`, and it automatically appears in the
 * Mosque Profile "Public website sections" manager.
 */
return [
    'sections' => [
        'donate'  => ['label' => 'Donate',          'description' => 'Donate button, nav link, and public donate page.',        'default' => true],
        'events'  => ['label' => 'Events',          'description' => 'Public listing of upcoming events and programmes.',       'default' => true],
        'news'    => ['label' => 'News & Notices',  'description' => 'Feed of your published announcements.',                    'default' => true],
        'janazah' => ['label' => 'Janazah Notices', 'description' => 'Scheduled funeral prayer announcements for the community.', 'default' => true],
        'team'          => ['label' => 'Imam & Team',       'description' => 'Introduce your imam and staff to the community.',       'default' => true],
        'classes'       => ['label' => 'Madrasah',          'description' => 'Advertise your classes, timings, and fees.',           'default' => true],
        'zakat'         => ['label' => 'Zakat Calculator',  'description' => 'A public Zakat calculator for your community.',         'default' => true],
        'guide'         => ['label' => 'Prayer Guide',      'description' => 'How to pray (Salah) — bilingual EN/BN with illustrations.', 'default' => true],
        'janazah_guide' => ['label' => 'Janazah Guide',     'description' => 'Funeral rites guide (ghusl, kafan, salat al-janazah) — bilingual EN/BN.', 'default' => true],
        'contact'       => ['label' => 'Contact / Ask Imam','description' => 'A contact form for questions and enquiries.',           'default' => true],
        'nikah_request' => ['label' => 'Nikah Requests',    'description' => 'Let visitors request a marriage booking.',             'default' => false],
        'volunteer'     => ['label' => 'Volunteer Sign-up', 'description' => 'Collect volunteer registrations.',                      'default' => false],
        'newsletter'    => ['label' => 'Newsletter',        'description' => 'Email sign-up widget in the footer.',                   'default' => false],
        'campaigns'     => ['label' => 'Fundraising',       'description' => 'Public fundraising campaigns with progress bars.',      'default' => true],
        'qibla'         => ['label' => 'Qibla Direction',   'description' => 'Show the Qibla bearing from your mosque.',              'default' => true],
        'calendar'      => ['label' => 'Hijri Calendar',    'description' => 'A monthly Gregorian/Hijri calendar.',                   'default' => true],
        'ramadan'       => ['label' => 'Ramadan Mode',      'description' => 'Sehri &amp; Iftar banner on the home page.',            'default' => false],
        'livestream'    => ['label' => 'Live Stream',       'description' => 'Embed a YouTube/Facebook live stream.',                 'default' => false],
    ],
];
