@props([
    'icon' => 'inbox',          // key into the icon map below (or pass a raw SVG path via `path`)
    'path' => null,             // raw SVG path `d` (overrides `icon`)
    'title' => 'Nothing here yet',
    'description' => null,
    'action' => null,           // CTA href
    'actionLabel' => null,      // CTA text
    'actionIcon' => 'plus',     // leading CTA icon: 'plus', 'reset' (clear filters), or 'none'
    'can' => true,              // gate the CTA (pass the same permission check as the page's Add button)
    'compact' => false,         // tighter padding for inline / small areas
    'size' => 'md',             // 'md' (default) or 'sm' for nested sub-tables
])

@php
    $icons = [
        'inbox'      => 'M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4',
        'members'    => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm7-4a3 3 0 11-6 0 3 3 0 016 0z',
        'staff'      => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'calendar'   => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'cash'       => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'megaphone'  => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z',
        'building'   => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'academic'   => 'M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
        'heart'      => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
        'moon'       => 'M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z',
        'shield'     => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'ticket'     => 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 010 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 010-4V7a2 2 0 00-2-2H5z',
        'document'   => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'clipboard'  => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        'bell'       => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
    ];
    $d = $path ?? ($icons[$icon] ?? $icons['inbox']);
    $sm = $size === 'sm';
    $pad = $sm ? 'px-4 py-6' : ($compact ? 'px-6 py-8' : 'px-6 py-14');
    $chip = $sm ? 'mb-2.5 h-10 w-10 rounded-xl' : 'mb-4 h-14 w-14 rounded-2xl';
    $iconSize = $sm ? 'h-5 w-5' : 'h-7 w-7';
@endphp

<div {{ $attributes->merge(['class' => "flex flex-col items-center justify-center text-center $pad"]) }}>
    <div class="flex items-center justify-center bg-gray-50 text-gray-300 ring-1 ring-gray-100 {{ $chip }}">
        <svg class="{{ $iconSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $d }}" />
        </svg>
    </div>
    <p class="text-sm font-semibold text-gray-900">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-xs text-sm text-gray-500">{{ $description }}</p>
    @endif
    @if ($action && $actionLabel && $can)
        @php
            $reset = $actionIcon === 'reset';
            $btn = $reset
                ? 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                : 'bg-emerald-600 text-white shadow-sm hover:bg-emerald-700';
            $iconPaths = [
                'plus'  => 'M12 4v16m8-8H4',
                'reset' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
            ];
        @endphp
        <a href="{{ $action }}"
           class="mt-5 inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-medium transition {{ $btn }}">
            @if ($actionIcon !== 'none')
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPaths[$actionIcon] ?? $iconPaths['plus'] }}" /></svg>
            @endif
            {{ $actionLabel }}
        </a>
    @endif
    {{ $slot }}
</div>
