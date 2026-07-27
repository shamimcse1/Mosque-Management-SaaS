<?php

/**
 * Finance module defaults. Seeded into every new tenant via the
 * TenantProvisioned event, then editable by the mosque. "Donations" is
 * intentionally NOT an income category here — donations live in their own
 * module and are folded into the P&L report as a separate income line.
 */

return [
    'default_income_categories' => [
        'Membership Fees',
        'Rent Income',
        'Other Income',
    ],

    'default_expense_categories' => [
        'Utility Bills',
        'Salaries',
        'Maintenance',
        'Equipment',
        'Charity',
        'Miscellaneous',
    ],
];
