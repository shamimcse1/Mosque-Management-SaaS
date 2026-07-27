@php
    $entitlements = app(\App\Modules\Entitlement\Services\Entitlements::class);
    $user = auth()->user();

    // group => [ [label, route, pattern, icon, feature|null, perm|null], … ]
    $groups = [
        '' => [
            ['Dashboard', 'dashboard', 'dashboard', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', null, null],
        ],
        'Community' => [
            ['Prayer', 'prayer.index', 'prayer.*', 'M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z', 'module.prayer', 'prayer.view'],
            ['Members', 'members.index', 'members.*', 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4z', 'module.members', 'members.view'],
            ['Staff', 'staff.index', 'staff.*', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'module.staff', 'staff.view'],
            ['Events', 'events.index', 'events.*', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'module.events', 'events.view'],
            ['Education', 'education.students.index', 'education.*', 'M12 14l9-5-9-5-9 5 9 5zm0 0v6', 'module.education', 'education.view'],
            ['Nikah', 'nikah.index', 'nikah.*', 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'module.nikah', 'nikah.view'],
            ['Janazah', 'janazah.index', 'janazah.*', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'module.janazah', 'janazah.view'],
            ['Announcements', 'announcements.index', 'announcements.*', 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4 4 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a4 4 0 01-1.564-.317z', 'module.announcements', 'announcements.view'],
            ['Assets', 'assets.index', 'assets.*', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'module.assets', 'assets.view'],
        ],
        'Finance' => [
            ['Donations', 'donations.index', 'donations.*', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1', 'module.donations', 'donations.view'],
            ['Campaigns', 'campaigns.index', 'campaigns.*', 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z', 'module.donations', 'donations.view'],
            ['Finance', 'finance.reports.profit_loss', 'finance.*', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'module.finance', 'finance.view'],
            ['Reports', 'reports.index', 'reports.*', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', null, 'reports.view'],
            ['Billing', 'billing.index', 'billing.*', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', null, 'settings.manage'],
        ],
        'Administration' => [
            ['Users', 'access.users.index', 'access.users.*', 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4z', null, 'users.manage'],
            ['Roles', 'access.roles.index', 'access.roles.*', 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z', null, 'roles.manage'],
            ['Activity Log', 'activity.index', 'activity.*', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', null, 'settings.manage'],
            ['Enquiries', 'website.messages.index', 'website.messages.*', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'website.public', 'settings.manage'],
            ['Prayer Guide', 'prayer-guide.index', 'prayer-guide.*', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 'website.public', 'settings.manage'],
            ['Settings', 'settings.general', 'settings.*', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z', null, 'settings.manage'],
        ],
    ];

    $visible = fn ($item) =>
        (! $item[4] || $entitlements->can($item[4])) &&
        (! $item[5] || $user->can($item[5]));
@endphp

<nav class="space-y-6">
    @foreach ($groups as $groupLabel => $items)
        @php($shown = array_filter($items, $visible))
        @if (count($shown))
            <div>
                @if ($groupLabel)
                    <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-400">{{ $groupLabel }}</div>
                @endif
                <div class="space-y-0.5">
                    @foreach ($shown as $item)
                        @php([$label, $route, $pattern, $icon] = $item)
                        @php($active = request()->routeIs($pattern))
                        <a href="{{ route($route) }}"
                           class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                  {{ $active ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                            <svg class="h-5 w-5 {{ $active ? 'text-emerald-600' : 'text-gray-400 group-hover:text-gray-500' }}"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $icon }}" />
                            </svg>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</nav>
