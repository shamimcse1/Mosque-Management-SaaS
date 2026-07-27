<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant?->name ?? 'Mosque' }}@hasSection('title') — @yield('title')@endif</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-50 text-gray-800">
    <header class="bg-emerald-800 text-white">
        <div class="{{ $containerClass ?? 'w-full' }} px-4 py-4 flex items-center justify-between">
            <a href="/" class="text-lg font-semibold">{{ $tenant?->name ?? 'Mosque' }}</a>
            <nav class="flex flex-wrap items-center justify-end gap-x-5 gap-y-2 text-sm">
                <a href="/" class="hover:text-emerald-200">Home</a>
                <a href="{{ route('public.prayers') }}" class="hover:text-emerald-200">Prayer Times</a>
                @if ($tenant?->showsSection('guide'))
                    <a href="{{ route('public.guide') }}" class="hover:text-emerald-200">Prayer Guide</a>
                @endif
                @if ($tenant?->showsSection('events'))
                    <a href="{{ route('public.events') }}" class="hover:text-emerald-200">Events</a>
                @endif
                @if ($tenant?->showsSection('news'))
                    <a href="{{ route('public.news') }}" class="hover:text-emerald-200">News</a>
                @endif
                @if ($tenant?->showsSection('janazah'))
                    <a href="{{ route('public.janazah') }}" class="hover:text-emerald-200">Janazah</a>
                @endif
                @if ($tenant?->showsSection('janazah_guide'))
                    <a href="{{ route('public.janazah_guide') }}" class="hover:text-emerald-200">Janazah Guide</a>
                @endif
                @if ($tenant?->showsSection('team'))
                    <a href="{{ route('public.team') }}" class="hover:text-emerald-200">Team</a>
                @endif
                @if ($tenant?->showsSection('classes'))
                    <a href="{{ route('public.madrasah') }}" class="hover:text-emerald-200">Madrasah</a>
                @endif
                @if ($tenant?->showsSection('zakat'))
                    <a href="{{ route('public.zakat') }}" class="hover:text-emerald-200">Zakat</a>
                @endif
                @if ($tenant?->showsSection('contact'))
                    <a href="{{ route('public.contact') }}" class="hover:text-emerald-200">Contact</a>
                @endif
                @if ($tenant?->showsSection('campaigns'))
                    <a href="{{ route('public.campaigns') }}" class="hover:text-emerald-200">Appeals</a>
                @endif
                @if ($tenant?->showsSection('donate'))
                    <a href="{{ route('public.donate') }}" class="hover:text-emerald-200">Donate</a>
                @endif
                <a href="/login" class="bg-white/10 hover:bg-white/20 rounded px-3 py-1">Login</a>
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
