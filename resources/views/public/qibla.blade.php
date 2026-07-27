@extends('public.layout')

@section('title', 'Qibla Direction')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Qibla Direction</h1>
        <p class="mt-1 text-sm text-gray-500">The direction of the Kaaba from {{ $tenant?->name }}.</p>
    </section>

    <div class="bg-white rounded-xl shadow-sm p-8 text-center max-w-md">
        @if ($bearing !== null)
            <svg viewBox="0 0 100 100" class="mx-auto h-52 w-52">
                <circle cx="50" cy="50" r="46" fill="none" stroke="#d1fae5" stroke-width="4" />
                <text x="50" y="13" text-anchor="middle" font-size="7" fill="#9ca3af">N</text>
                <text x="90" y="52" text-anchor="middle" font-size="7" fill="#9ca3af">E</text>
                <text x="50" y="94" text-anchor="middle" font-size="7" fill="#9ca3af">S</text>
                <text x="10" y="52" text-anchor="middle" font-size="7" fill="#9ca3af">W</text>
                <g transform="rotate({{ $bearing }} 50 50)">
                    <line x1="50" y1="50" x2="50" y2="16" stroke="#059669" stroke-width="3" />
                    <polygon points="50,10 45,19 55,19" fill="#059669" />
                </g>
                <circle cx="50" cy="50" r="3.5" fill="#047857" />
            </svg>
            <div class="mt-6 text-3xl font-bold text-emerald-700">{{ round($bearing) }}°</div>
            <p class="mt-1 text-sm text-gray-500">from true North · face this way to pray</p>
        @else
            <p class="text-gray-400">Qibla direction is unavailable — the mosque's prayer location isn't configured yet.</p>
        @endif
    </div>
@endsection
