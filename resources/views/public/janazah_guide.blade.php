@extends('public.layout')

@section('title', 'Janazah Guide')

@section('content')
    <div x-data="{ lang: 'both' }">
        <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-emerald-800">Janazah Guide · <span class="text-emerald-600">জানাযার নির্দেশিকা</span></h1>
                    <p class="mt-1 text-sm text-gray-500">Funeral rites — English &amp; বাংলা.</p>
                </div>
                <x-lang-toggle />
            </div>
        </section>

        <x-guide-disclaimer class="mb-6" />

        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($steps as $step)
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-sm font-semibold text-gray-900" x-show="lang !== 'bn'">{{ $step['title'] }}</h3>
                    <p class="text-xs font-medium text-gray-500" x-show="lang !== 'en'" lang="bn">{{ $step['title_bn'] }}</p>
                    <ul class="mt-3 space-y-3 text-sm text-gray-600">
                        @foreach ($step['items'] as [$en, $bn])
                            <li class="flex gap-2">
                                <svg class="mt-0.5 h-4 w-4 flex-none text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                <span>
                                    <span x-show="lang !== 'bn'">{!! $en !!}</span>
                                    <span class="block text-gray-500" :class="lang === 'both' ? 'mt-0.5' : ''" x-show="lang !== 'en'" lang="bn">{!! $bn !!}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
@endsection
