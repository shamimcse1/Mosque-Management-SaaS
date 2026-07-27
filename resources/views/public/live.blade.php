@extends('public.layout')

@section('title', 'Live')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Live Stream</h1>
        <p class="mt-1 text-sm text-gray-500">Watch {{ $tenant?->name }} live.</p>
    </section>

    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
        @if ($embed)
            <div class="relative w-full overflow-hidden rounded-lg" style="padding-top: 56.25%;">
                <iframe src="{{ $embed }}" class="absolute inset-0 h-full w-full" frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            </div>
        @elseif ($rawUrl)
            <div class="p-8 text-center">
                <a href="{{ $rawUrl }}" target="_blank" rel="noopener"
                   class="inline-flex rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Watch live ↗</a>
            </div>
        @else
            <div class="p-10 text-center text-gray-400">No live stream is set up right now.</div>
        @endif
    </div>
@endsection
