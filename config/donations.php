<?php

/**
 * Donation module defaults. The categories below are seeded into every new
 * tenant via the TenantProvisioned event listener, then become editable by the
 * mosque. Reordering/adding here only affects newly-created tenants.
 */

return [
    'default_categories' => [
        'General Donation',
        'Zakat',
        'Sadaqah',
        'Fitra',
        'Qurbani',
        'Mosque Construction',
        'Education Fund',
    ],
];
