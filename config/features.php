<?php

/**
 * FEATURE REGISTRY
 * -----------------------------------------------------------------------------
 * The single source of truth for every gateable capability in the platform.
 * The entitlements engine (App\Modules\Entitlement) reads this registry; plans
 * grant a subset of these keys, and quotas cap the numeric ones.
 *
 * To reuse this engine in another product you only replace THIS file plus the
 * plan seed data — no engine code changes.
 *
 * Convention: dot-namespaced keys grouped as `<domain>.<feature>`.
 */

return [

    // Feature flags (boolean capabilities gated by plan / override).
    'features' => [
        'module.prayer'        => ['label' => 'Prayer Management',   'group' => 'core'],
        'module.members'       => ['label' => 'Member Management',   'group' => 'core'],
        'module.staff'         => ['label' => 'Staff Management',     'group' => 'core'],
        'module.finance'       => ['label' => 'Finance Management',   'group' => 'core'],
        'module.donations'     => ['label' => 'Donation Management',  'group' => 'core'],
        'module.events'        => ['label' => 'Event Management',     'group' => 'community'],
        'module.education'     => ['label' => 'Education Management', 'group' => 'community'],
        'module.nikah'         => ['label' => 'Nikah Management',     'group' => 'community'],
        'module.janazah'       => ['label' => 'Janazah Management',   'group' => 'community'],
        'module.assets'        => ['label' => 'Asset Management',     'group' => 'operations'],
        'module.announcements' => ['label' => 'Announcements',        'group' => 'operations'],
        'donations.online'     => ['label' => 'Online Donations',     'group' => 'monetization'],
        'website.public'       => ['label' => 'Public Website',       'group' => 'community'],
        'branding.whitelabel'  => ['label' => 'White-Label / Custom Domain', 'group' => 'premium'],
        'integration.api'      => ['label' => 'REST API Access',      'group' => 'premium'],
    ],

    // Numeric quotas (capped per plan; -1 or null = unlimited).
    'quotas' => [
        'members'    => ['label' => 'Members',      'unit' => 'count'],
        'staff'      => ['label' => 'Staff',        'unit' => 'count'],
        'branches'   => ['label' => 'Branches',     'unit' => 'count'],
        'storage_mb' => ['label' => 'File Storage', 'unit' => 'MB'],
    ],

];
