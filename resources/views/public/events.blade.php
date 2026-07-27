@extends('public.layout')

@section('title', 'Events')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Upcoming Events</h1>
        <p class="mt-1 text-sm text-gray-500">Programmes and gatherings at {{ $tenant?->name }}.</p>
    </section>

    <div class="space-y-4">
        @forelse ($events as $event)
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-gray-900">{{ $event->title }}</h2>
                        <div class="mt-1 text-sm text-gray-500">
                            {{ $event->starts_at->format('l, d M Y · g:i A') }}
                            @if ($event->location) · {{ $event->location }}@endif
                        </div>
                        @if ($event->description)
                            <p class="mt-3 text-sm leading-relaxed text-gray-600 whitespace-pre-line">{{ $event->description }}</p>
                        @endif
                    </div>
                    <span class="shrink-0 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium capitalize text-emerald-700">{{ $event->type }}</span>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl shadow-sm p-10 text-center text-gray-400">No upcoming events right now — please check back soon.</div>
        @endforelse
    </div>
@endsection
