@extends('public.layout')

@section('content')
@php
    // Bangla prayer names for the schedule table.
    $bnPrayers = ['fajr' => 'ফজর', 'sunrise' => 'সূর্যোদয়', 'dhuhr' => 'যোহর', 'zuhr' => 'যোহর', 'asr' => 'আসর', 'maghrib' => 'মাগরিব', 'isha' => 'এশা', 'jumma' => 'জুমা'];
@endphp
{{-- `lang` comes from the layout's <body> scope; the toggle lives in the header. --}}
<div>

    @if ($tenant?->showsSection('ramadan') && $schedule)
        <div class="mb-6 rounded-xl bg-gradient-to-r from-emerald-700 to-teal-700 p-5 text-white">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-sm font-semibold uppercase tracking-wide text-emerald-100"><x-bi en="Ramadan · Today" bn="রমজান · আজ" /></div>
                    <div class="text-xs text-emerald-100/80">{{ $schedule['hijri'] }}</div>
                </div>
                <div class="flex gap-6 text-center">
                    <div><div class="text-xs text-emerald-100"><x-bi en="Sehri ends (Fajr)" bn="সেহরি শেষ (ফজর)" /></div><div class="text-xl font-bold">{{ $schedule['prayers']['fajr']['azan']->format('g:i A') }}</div></div>
                    <div><div class="text-xs text-emerald-100"><x-bi en="Iftar (Maghrib)" bn="ইফতার (মাগরিব)" /></div><div class="text-xl font-bold">{{ $schedule['prayers']['maghrib']['azan']->format('g:i A') }}</div></div>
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
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('public.prayers') }}" class="bg-emerald-700 text-white rounded-md px-5 py-2 text-sm hover:bg-emerald-800"><x-bi en="Prayer Times" bn="নামাজের সময়সূচি" /></a>
            @if ($tenant?->showsSection('events'))
                <a href="{{ route('public.events') }}" class="border border-emerald-700 text-emerald-700 rounded-md px-5 py-2 text-sm hover:bg-emerald-50"><x-bi en="Events" bn="ইভেন্টসমূহ" /></a>
            @endif
            @if ($tenant?->showsSection('donate'))
                <a href="{{ route('public.donate') }}" class="border border-emerald-700 text-emerald-700 rounded-md px-5 py-2 text-sm hover:bg-emerald-50"><x-bi en="Donate" bn="দান করুন" /></a>
            @endif
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Today's prayer times --}}
        <section class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-baseline justify-between mb-4">
                <h2 class="font-semibold text-gray-800"><x-bi en="Today's Prayers" bn="আজকের নামাজ" /></h2>
                @if ($schedule)<span class="text-sm text-emerald-700">{{ $schedule['hijri'] }}</span>@endif
            </div>
            @if ($schedule)
                <table class="w-full text-sm">
                    @foreach ($schedule['prayers'] as $name => $p)
                        <tr class="border-b border-gray-50">
                            <td class="py-2 font-medium"><x-bi :en="ucfirst($name)" :bn="$bnPrayers[strtolower($name)] ?? ucfirst($name)" /></td>
                            <td class="py-2 text-right">{{ $p['azan']->format('g:i A') }}</td>
                            <td class="py-2 text-right text-gray-400 text-xs"><x-bi en="Iqamah" bn="ইকামত" /> {{ $p['iqamah']->format('g:i A') }}</td>
                        </tr>
                    @endforeach
                </table>
            @else
                <p class="text-gray-400 text-sm"><x-bi en="Prayer times are not configured yet." bn="নামাজের সময় এখনো নির্ধারণ করা হয়নি।" /></p>
            @endif
        </section>

        {{-- Upcoming events --}}
        <section class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="font-semibold text-gray-800 mb-4"><x-bi en="Upcoming Events" bn="আসন্ন ইভেন্ট" /></h2>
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
                    <li class="py-3 text-gray-400"><x-bi en="No upcoming events." bn="কোনো আসন্ন ইভেন্ট নেই।" /></li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Contact --}}
    @if ($profile && ($profile->phone || $profile->email))
        <section class="bg-white rounded-xl shadow-sm p-6 mt-6 text-sm text-gray-600">
            <h2 class="font-semibold text-gray-800 mb-2"><x-bi en="Contact" bn="যোগাযোগ" /></h2>
            @if ($profile->phone)<div>📞 {{ $profile->phone }}</div>@endif
            @if ($profile->email)<div>✉️ {{ $profile->email }}</div>@endif
        </section>
    @endif
</div>
@endsection
