@extends('public.layout')
@section('title', 'Donate')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-8 max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold text-emerald-800 text-center">Support {{ $tenant?->name }}</h1>
        <p class="text-center text-gray-500 mt-2">Your contribution keeps the mosque and its programs running.</p>

        <div class="mt-6">
            <h2 class="font-semibold text-gray-800 mb-2 text-sm">Ways to give</h2>
            <div class="flex flex-wrap gap-2">
                @forelse ($categories as $category)
                    <span class="inline-flex px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-sm">{{ $category->name }}</span>
                @empty
                    <span class="text-gray-400 text-sm">General donations welcome.</span>
                @endforelse
            </div>
        </div>

        @if ($profile?->bank_info)
            <div class="mt-6">
                <h2 class="font-semibold text-gray-800 mb-2 text-sm">Bank details</h2>
                <pre class="bg-gray-50 rounded-lg p-4 text-sm text-gray-700 whitespace-pre-wrap">{{ $profile->bank_info }}</pre>
            </div>
        @endif

        <div class="mt-6 text-sm text-gray-500">
            To make a donation in person or arrange a transfer, please contact us
            @if ($profile?->phone) at {{ $profile->phone }}@endif.
        </div>
    </section>
@endsection
