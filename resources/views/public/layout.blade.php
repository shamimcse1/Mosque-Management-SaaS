<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php
        $siteName = $tenant?->name ?? 'Mosque';
        $pageSection = trim($__env->yieldContent('title'));
        $pageTitle = $siteName.($pageSection !== '' ? ' — '.$pageSection : '');
        $metaDesc = $siteName.' — daily prayer times, events, education, donations and community services.';
        $ldProfile = \App\Modules\MosqueProfile\Models\MosqueProfile::first();
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDesc }}">

    {{-- Open Graph / social sharing --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDesc }}">

    {{-- Structured data (schema.org Mosque) for rich search results --}}
    <script type="application/ld+json">
        {!! json_encode(array_filter([
            '@'.'context' => 'https://schema.org',
            '@type'       => 'Mosque',
            'name'        => $siteName,
            'url'         => url('/'),
            'description' => $ldProfile?->about ?: $metaDesc,
            'telephone'   => $ldProfile?->phone,
            'email'       => $ldProfile?->email,
            'address'     => $ldProfile?->address ? ['@type' => 'PostalAddress', 'streetAddress' => $ldProfile->address] : null,
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="font-sans antialiased bg-gray-50 text-gray-800"
      x-data="{ lang: localStorage.getItem('public_lang') || 'bn' }"
      x-init="$watch('lang', v => localStorage.setItem('public_lang', v))">
    @php
        $navItems = collect([
            ['label' => 'Home',          'url' => url('/'),                     'section' => null],
            ['label' => 'Prayer Times',  'url' => route('public.prayers'),      'section' => null],
            ['label' => 'Prayer Guide',  'url' => route('public.guide'),        'section' => 'guide'],
            ['label' => 'Events',        'url' => route('public.events'),       'section' => 'events'],
            ['label' => 'News',          'url' => route('public.news'),         'section' => 'news'],
            ['label' => 'Janazah',       'url' => route('public.janazah'),      'section' => 'janazah'],
            ['label' => 'Janazah Guide', 'url' => route('public.janazah_guide'),'section' => 'janazah_guide'],
            ['label' => 'Team',          'url' => route('public.team'),         'section' => 'team'],
            ['label' => 'Madrasah',      'url' => route('public.madrasah'),     'section' => 'classes'],
            ['label' => 'Zakat',         'url' => route('public.zakat'),        'section' => 'zakat'],
            ['label' => 'Contact',       'url' => route('public.contact'),      'section' => 'contact'],
            ['label' => 'Appeals',       'url' => route('public.campaigns'),    'section' => 'campaigns'],
            ['label' => 'Donate',        'url' => route('public.donate'),       'section' => 'donate'],
        ])->filter(fn ($i) => $i['section'] === null || $tenant?->showsSection($i['section']));
    @endphp

    <header class="bg-emerald-800 text-white" x-data="{ open: false }" @keydown.escape.window="open = false">
        <div class="{{ $containerClass ?? 'w-full' }} px-4 py-4 flex items-center justify-between gap-3">
            <a href="/" class="text-lg font-semibold">{{ $tenant?->name ?? 'Mosque' }}</a>

            {{-- Desktop nav --}}
            <nav class="hidden flex-wrap items-center justify-end gap-x-4 gap-y-2 text-sm lg:flex">
                @foreach ($navItems as $item)
                    <a href="{{ $item['url'] }}" class="hover:text-emerald-200">{{ $item['label'] }}</a>
                @endforeach
                <a href="/login" class="rounded bg-white/10 px-3 py-1 hover:bg-white/20">Login</a>
                <x-lang-toggle :both="false" />
            </nav>

            {{-- Mobile toggle --}}
            <button type="button" @click="open = !open" class="text-white lg:hidden" :aria-expanded="open" aria-label="Toggle menu">
                <svg x-show="!open" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="open" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Mobile menu --}}
        <div x-show="open" x-cloak x-transition.opacity class="border-t border-white/10 lg:hidden">
            <nav class="{{ $containerClass ?? 'w-full' }} flex flex-col px-4 pb-3 text-sm">
                @foreach ($navItems as $item)
                    <a href="{{ $item['url'] }}" class="border-b border-white/5 py-2.5 hover:text-emerald-200">{{ $item['label'] }}</a>
                @endforeach
                <a href="/login" class="py-2.5 hover:text-emerald-200">Login</a>
                <div class="py-2.5"><x-lang-toggle :both="false" /></div>
            </nav>
        </div>
    </header>

    <main class="{{ $containerClass ?? 'w-full' }} px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="border-t border-gray-200 mt-12 bg-white">
        <div class="{{ $containerClass ?? 'w-full' }} px-4 py-8">
            @php($footerSections = ['contact','nikah_request','volunteer','newsletter','qibla','calendar','livestream'])
            @if (collect($footerSections)->contains(fn ($s) => $tenant?->showsSection($s)))
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <div class="font-semibold text-gray-900">{{ $tenant?->name }}</div>
                        <p class="mt-1 text-sm text-gray-500">Serving our community.</p>
                    </div>

                    @if ($tenant?->showsSection('contact') || $tenant?->showsSection('nikah_request') || $tenant?->showsSection('volunteer'))
                        <div>
                            <div class="text-sm font-semibold text-gray-700">Get in touch</div>
                            <ul class="mt-2 space-y-1.5 text-sm text-gray-500">
                                @if ($tenant?->showsSection('contact'))<li><a href="{{ route('public.contact') }}" class="hover:text-emerald-700">Contact / Ask the Imam</a></li>@endif
                                @if ($tenant?->showsSection('nikah_request'))<li><a href="{{ route('public.nikah_request') }}" class="hover:text-emerald-700">Request a Nikah</a></li>@endif
                                @if ($tenant?->showsSection('volunteer'))<li><a href="{{ route('public.volunteer') }}" class="hover:text-emerald-700">Volunteer with us</a></li>@endif
                            </ul>
                        </div>
                    @endif

                    @if ($tenant?->showsSection('qibla') || $tenant?->showsSection('calendar') || $tenant?->showsSection('livestream'))
                        <div>
                            <div class="text-sm font-semibold text-gray-700">Explore</div>
                            <ul class="mt-2 space-y-1.5 text-sm text-gray-500">
                                @if ($tenant?->showsSection('qibla'))<li><a href="{{ route('public.qibla') }}" class="hover:text-emerald-700">Qibla direction</a></li>@endif
                                @if ($tenant?->showsSection('calendar'))<li><a href="{{ route('public.calendar') }}" class="hover:text-emerald-700">Hijri calendar</a></li>@endif
                                @if ($tenant?->showsSection('livestream'))<li><a href="{{ route('public.live') }}" class="hover:text-emerald-700">Live stream</a></li>@endif
                            </ul>
                        </div>
                    @endif

                    @if ($tenant?->showsSection('newsletter'))
                        <div>
                            <div class="text-sm font-semibold text-gray-700">Newsletter</div>
                            <p class="mt-1 text-xs text-gray-500">Get announcements by email.</p>
                            <form method="POST" action="{{ route('public.subscribe') }}" class="mt-2 flex gap-2">
                                @csrf
                                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                                <input type="email" name="email" required placeholder="Your email" class="w-full rounded-lg border-gray-300 text-sm">
                                <button class="shrink-0 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Join</button>
                            </form>
                        </div>
                    @endif
                </div>
                <hr class="my-6 border-gray-100">
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-gray-500">
                <span>© {{ now()->year }} {{ $tenant?->name }}</span>
                <span>Powered by Mosque Management SaaS</span>
            </div>
        </div>
    </footer>
</body>
</html>
