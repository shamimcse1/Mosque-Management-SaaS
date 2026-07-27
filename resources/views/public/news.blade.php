@extends('public.layout')

@section('title', 'News')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">News &amp; Notices</h1>
        <p class="mt-1 text-sm text-gray-500">Latest announcements from {{ $tenant?->name }}.</p>
    </section>

    <div class="space-y-4">
        @forelse ($announcements as $a)
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center gap-2">
                    <h2 class="font-semibold text-gray-900">{{ $a->title }}</h2>
                    @if ($a->type !== 'general')
                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium capitalize text-amber-700">{{ $a->type }}</span>
                    @endif
                </div>
                <div class="mt-0.5 text-xs text-gray-400">{{ optional($a->published_at)->format('d M Y') }}</div>
                <p class="mt-3 text-sm leading-relaxed text-gray-600 whitespace-pre-line">{{ $a->body }}</p>
            </div>
        @empty
            <div class="bg-white rounded-xl shadow-sm p-10 text-center text-gray-400">No announcements yet.</div>
        @endforelse
    </div>

    @if ($announcements->hasPages())
        <div class="mt-6">{{ $announcements->links() }}</div>
    @endif
@endsection
