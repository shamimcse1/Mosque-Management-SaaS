<?php

/**
 * RBAC TEMPLATES
 * -----------------------------------------------------------------------------
 * Default permissions and role templates seeded into every new tenant. Because
 * roles are tenant-scoped (spatie teams, team_id = tenant_id), each mosque gets
 * its own editable copy — a Mosque Admin can rename, extend, or delete them.
 *
 * Wildcards ('*') in a template expand to every permission at seed time.
 */

return [

    // Master permission list (grouped for readability only).
    'permissions' => [
        // Prayer
        'prayer.view', 'prayer.manage',
        // Members
        'members.view', 'members.manage',
        // Staff
        'staff.view', 'staff.manage',
        // Finance
        'finance.view', 'finance.manage',
        // Donations
        'donations.view', 'donations.manage',
        // Events
        'events.view', 'events.manage',
        // Education (education.teach = teacher academic ops; education.fees =
        // accountant fee ops; education.self = student/parent read-own portals)
        'education.view', 'education.manage', 'education.teach', 'education.fees', 'education.self',
        // Announcements
        'announcements.view', 'announcements.manage',
        // Nikah
        'nikah.view', 'nikah.manage',
        // Janazah
        'janazah.view', 'janazah.manage',
        // Assets
        'assets.view', 'assets.manage',
        // Reports
        'reports.view',
        // Settings & access control
        'settings.manage', 'roles.manage', 'users.manage',
    ],

    // Default role templates. Key = role name; value = permissions ('*' = all).
    'roles' => [
        'Mosque Admin' => ['*'],

        'Imam' => [
            'prayer.view', 'prayer.manage',
            'announcements.view', 'announcements.manage',
            'events.view',
            'nikah.view', 'nikah.manage',
            'janazah.view', 'janazah.manage',
        ],

        'Accountant' => [
            'finance.view', 'finance.manage',
            'donations.view', 'donations.manage',
            'reports.view',
            'education.view', 'education.fees',
        ],

        'Staff' => [
            'events.view', 'events.manage',
            'members.view',
            'assets.view',
        ],

        'Member' => [
            'prayer.view',
            'announcements.view',
            'events.view',
        ],

        // Education portal roles (mobile API actors).
        'Teacher' => [
            'education.view', 'education.teach',
            'announcements.view',
        ],

        'Student' => [
            'education.self',
        ],

        'Parent' => [
            'education.self',
        ],
    ],

];
