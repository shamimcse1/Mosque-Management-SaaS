@extends('public.layout')

@section('title', 'Imam & Team')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Our Imam &amp; Team</h1>
        <p class="mt-1 text-sm text-gray-500">The people serving {{ $tenant?->name }}.</p>
    </section>

    @if ($staff->isEmpty())
        <div class="bg-white rounded-xl shadow-sm p-10 text-center text-gray-400">Team details coming soon.</div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($staff as $member)
                <div class="bg-white rounded-xl shadow-sm p-6 flex items-center gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 text-lg font-bold text-white">
                        {{ strtoupper(substr($member->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-gray-900 truncate">{{ $member->name }}</div>
                        <div class="text-sm text-emerald-700">{{ $member->designation ?: 'Team member' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
