@extends('public.layout')

@section('content')
    @if ($tenant?->showsSection('ramadan') && $schedule)
        <div class="mb-6 rounded-xl bg-gradient-to-r from-emerald-700 to-teal-700 p-5 text-white">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-sm font-semibold uppercase tracking-wide text-emerald-100">Ramadan · Today</div>
                    <div class="text-xs text-emerald-100/80">{{ $schedule['hijri'] }}</div>
                </div>
                <div class="flex gap-6 text-center">
                    <div><div class="text-xs text-emerald-100">Sehri ends (Fajr)</div><div class="text-xl font-bold">{{ $schedule['prayers']['fajr']['azan']->format('g:i A') }}</div></div>
                    <div><div class="text-xs text-emerald-100">Iftar (Maghrib)</div><div class="text-xl font-bold">{{ $schedule['prayers']['maghrib']['azan']->format('g:i A') }}</div></div>
                </div>
            </div>
        </div>
    @endif

    {{-- Hero --}}
    <section class="bg-white rounded-xl shadow-sm p-8 text-center mb-8">
        <h1 class="text-3xl font-bold text-emerald-800">{{ $tenant?->name }}</h1>
        @if ($profile?->address)
            <p class="mt-2 text-gray-500">{{ $profile->address }}</p>
        @endif
        @if ($profile?->about)
            <p class="mt-4 max-w-2xl mx-auto text-gray-600">{{ $profile->about }}</p>
        @endif
        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('public.prayers') }}" class="bg-emerald-700 text-white rounded-md px-5 py-2 text-sm hover:bg-emerald-800">Prayer Times</a>
            @if ($tenant?->showsSection('events'))
                <a href="{{ route('public.events') }}" class="border border-emerald-700 text-emerald-700 rounded-md px-5 py-2 text-sm hover:bg-emerald-50">Events</a>
            @endif
            @if ($tenant?->showsSection('donate'))
                <a href="{{ route('public.donate') }}" class="border border-emerald-700 text-emerald-700 rounded-md px-5 py-2 text-sm hover:bg-emerald-50">Donate</a>
            @endif
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Today's prayer times --}}
        <section class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-baseline justify-between mb-4">
                <h2 class="font-semibold text-gray-800">Today's Prayers</h2>
                @if ($schedule)<span class="text-sm text-emerald-700">{{ $schedule['hijri'] }}</span>@endif
            </div>
            @if ($schedule)
                <table class="w-full text-sm">
                    @foreach ($schedule['prayers'] as $name => $p)
                        <tr class="border-b border-gray-50">
                            <td class="py-2 capitalize font-medium">{{ $name }}</td>
                            <td class="py-2 text-right">{{ $p['azan']->format('g:i A') }}</td>
                            <td class="py-2 text-right text-gray-400 text-xs">Iqamah {{ $p['iqamah']->format('g:i A') }}</td>
                        </tr>
                    @endforeach
                </table>
            @else
                <p class="text-gray-400 text-sm">Prayer times are not configured yet.</p>
            @endif
        </section>

        {{-- Upcoming events --}}
        <section class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="font-semibold text-gray-800 mb-4">Upcoming Events</h2>
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($events as $event)
                    <li class="py-3">
                        <div class="font-medium text-gray-900">{{ $event->title }}</div>
                        <div class="text-gray-500 text-xs mt-0.5">
                            {{ $event->starts_at->format('D, d M Y · g:i A') }}
                            @if ($event->location) · {{ $event->location }}@endif
                        </div>
                    </li>
                @empty
                    <li class="py-3 text-gray-400">No upcoming events.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Contact --}}
    @if ($profile && ($profile->phone || $profile->email))
        <section class="bg-white rounded-xl shadow-sm p-6 mt-6 text-sm text-gray-600">
            <h2 class="font-semibold text-gray-800 mb-2">Contact</h2>
            @if ($profile->phone)<div>📞 {{ $profile->phone }}</div>@endif
            @if ($profile->email)<div>✉️ {{ $profile->email }}</div>@endif
        </section>
    @endif
@endsection
