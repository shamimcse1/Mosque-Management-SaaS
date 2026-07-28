<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') === 'Laravel' ? 'Mosque Manager' : config('app.name') }} — Run your mosque from one place</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.theme')
</head>
<body class="mm-app min-h-screen bg-gray-50 font-sans text-gray-800 antialiased">
@php
    $brand = config('app.name') === 'Laravel' ? 'Mosque Manager' : config('app.name');
@endphp

    {{-- Nav --}}
    <header class="sticky top-0 z-20 border-b border-gray-200 bg-white/80 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3.5 sm:px-6">
            <a href="/" class="flex shrink-0 items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 font-bold text-white">
                    {{ strtoupper(substr($brand, 0, 1)) }}
                </span>
                <span class="whitespace-nowrap text-sm font-semibold text-gray-900">{{ $brand }}</span>
            </a>
            <nav class="ms-auto flex items-center gap-2 sm:gap-3">
                @include('layouts.partials.theme-toggle')
                {{-- Redundant on mobile (the hero has a Log in CTA), so hidden on small screens. --}}
                <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-900 sm:inline-block">Log in</a>
                <a href="{{ route('onboarding.show') }}"
                   class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                    Start free
                </a>
            </nav>
        </div>
    </header>

    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 -top-24 -z-10 flex justify-center">
            <div class="h-72 w-[42rem] max-w-full rounded-full bg-emerald-200/40 blur-3xl dark:bg-emerald-500/10"></div>
        </div>
        <div class="mx-auto max-w-3xl px-4 pb-16 pt-16 text-center sm:pt-24">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                Multi-tenant mosque management platform
            </span>
            <h1 class="mt-6 text-4xl font-bold tracking-tight text-gray-900 sm:text-5xl">
                Run your entire mosque<br class="hidden sm:block"> from one calm place.
            </h1>
            <p class="mx-auto mt-5 max-w-xl text-base leading-relaxed text-gray-600">
                Prayer times, members and families, donations and Zakat, events, education, Nikah &amp; Janazah,
                staff and finance — every part of your masjid, in a single secure workspace.
            </p>
            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('onboarding.show') }}"
                   class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 sm:w-auto">
                    Start free
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </a>
                <a href="{{ route('login') }}"
                   class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-6 py-3 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 sm:w-auto">
                    Log in
                </a>
            </div>
            <p class="mt-4 text-xs text-gray-500">No credit card required · Set up your masjid in minutes</p>
        </div>
    </section>

    {{-- Feature grid --}}
    @php
        $features = [
            ['t' => 'Prayer times', 'd' => 'Daily salah schedule with calculation methods, Jummah, and iqamah overrides — plus a public prayer-times page.',
             'i' => 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.36 6.36l-.71-.71M6.34 6.34l-.71-.71m12.73 0l-.71.71M6.34 17.66l-.71.71M16 12a4 4 0 11-8 0 4 4 0 018 0z'],
            ['t' => 'Members & families', 'd' => 'A living register of your congregation grouped into households, with member IDs and QR cards.',
             'i' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm7-4a3 3 0 11-6 0 3 3 0 016 0z'],
            ['t' => 'Donations & Zakat', 'd' => 'Record contributions, issue receipts, track categories, and run a built-in Zakat calculator.',
             'i' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
            ['t' => 'Events & education', 'd' => 'Schedule events with registrations, and run your madrasah — classes, students, attendance, and results.',
             'i' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42a12.08 12.08 0 01.66 6.48A11.95 11.95 0 0012 20a11.95 11.95 0 00-6.82-3 12.08 12.08 0 01.66-6.48L12 14z'],
            ['t' => 'Nikah & Janazah', 'd' => 'Register marriages with printable certificates, and manage janazah records, prayers, and burials.',
             'i' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
            ['t' => 'Finance & reports', 'd' => 'Track income and expenses, manage staff salaries and assets, and export clean financial reports.',
             'i' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ];
    @endphp
    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        <div class="mx-auto max-w-2xl text-center">
            <h2 class="text-2xl font-bold text-gray-900 sm:text-3xl">Everything your masjid runs on</h2>
            <p class="mt-3 text-gray-600">One workspace for the whole community — with roles, permissions, and plan-based features built in.</p>
        </div>
        <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($features as $f)
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="{{ $f['i'] }}" /></svg>
                    </div>
                    <h3 class="mt-4 text-base font-semibold text-gray-900">{{ $f['t'] }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600">{{ $f['d'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Trust strip --}}
    <section class="mx-auto max-w-6xl px-4 pb-4 sm:px-6">
        <div class="grid grid-cols-2 gap-4 rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm sm:grid-cols-4">
            @foreach ([['Secure', 'Row-level tenant isolation'], ['Roles', 'Granular permissions'], ['Bilingual', 'Ready for your community'], ['Yours', 'Custom domain & branding']] as $item)
                <div>
                    <div class="text-sm font-semibold text-gray-900">{{ $item[0] }}</div>
                    <div class="mt-0.5 text-xs text-gray-500">{{ $item[1] }}</div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- CTA band --}}
    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-700 px-6 py-12 text-center shadow-sm sm:py-16">
            <h2 class="text-2xl font-bold text-white sm:text-3xl">Ready to bring your masjid online?</h2>
            <p class="mx-auto mt-3 max-w-lg text-emerald-50">Create your workspace in minutes and invite your team. No credit card required.</p>
            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('onboarding.show') }}"
                   class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-white px-6 py-3 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50 sm:w-auto">
                    Start free
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </a>
                <a href="{{ route('login') }}"
                   class="inline-flex w-full items-center justify-center rounded-lg border border-white/40 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10 sm:w-auto">
                    Log in
                </a>
            </div>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="border-t border-gray-200">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 py-6 text-sm text-gray-500 sm:flex-row sm:px-6">
            <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-md bg-gradient-to-br from-emerald-500 to-teal-600 text-xs font-bold text-white">{{ strtoupper(substr($brand, 0, 1)) }}</span>
                <span class="font-medium text-gray-700">{{ $brand }}</span>
            </div>
            <div>&copy; {{ date('Y') }} {{ $brand }}. All rights reserved.</div>
        </div>
    </footer>
</body>
</html>
