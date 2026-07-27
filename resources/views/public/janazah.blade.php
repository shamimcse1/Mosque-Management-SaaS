@extends('public.layout')

@section('title', 'Janazah Notices')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Janazah Notices</h1>
        <p class="mt-1 text-sm text-gray-500">إِنَّا لِلّٰهِ وَإِنَّا إِلَيْهِ رَاجِعُون — scheduled funeral prayers.</p>
    </section>

    <div class="space-y-4">
        @forelse ($records as $r)
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="font-semibold text-gray-900">
                    {{ $r->deceased_name }}
                    @if ($r->age)<span class="text-sm font-normal text-gray-400">· {{ $r->age }} yrs</span>@endif
                </h2>
                <div class="mt-3 grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-gray-400">Janazah prayer</dt><dd class="mt-0.5 font-medium text-gray-900">{{ optional($r->janazah_at)->format('D, d M · g:i A') ?? 'To be announced' }}</dd></div>
                    <div><dt class="text-gray-400">Burial</dt><dd class="mt-0.5 font-medium text-gray-900">{{ $r->burial_location ?: '—' }}</dd></div>
                    <div><dt class="text-gray-400">Contact</dt><dd class="mt-0.5 font-medium text-gray-900">{{ $r->contact_phone ?: '—' }}</dd></div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl shadow-sm p-10 text-center text-gray-400">No scheduled janazah at this time.</div>
        @endforelse
    </div>
@endsection
