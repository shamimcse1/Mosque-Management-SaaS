@extends('public.layout')

@section('title', 'Prayer Guide')

@section('content')
    <style>
        .pf-fill { fill: #059669; }
        .pf-lb { stroke: #059669; stroke-width: 10; stroke-linecap: round; fill: none; }
        .pf-lm { stroke: #059669; stroke-width: 7; stroke-linecap: round; fill: none; }
        .pf-gnd { stroke: #a7f3d0; stroke-width: 3; stroke-linecap: round; }
    </style>

    <div x-data="{ lang: 'both' }">
        <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-emerald-800">How to Pray · <span class="text-emerald-600">নামাজের নিয়ম</span></h1>
                    <p class="mt-1 text-sm text-gray-500">The steps of Salah — English &amp; বাংলা.</p>
                </div>
                <x-lang-toggle />
            </div>
        </section>

        <x-guide-disclaimer class="mb-6" />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($steps as $i => $step)
                <div class="bg-white rounded-xl shadow-sm p-5 flex gap-4">
                    <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-emerald-50">
                        @include('public.partials.prayer-figure', ['fig' => $step['fig']])
                    </div>
                    <div class="min-w-0">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-emerald-50 text-xs font-bold text-emerald-700">{{ $i + 1 }}</span>
                        <div class="mt-1 font-semibold text-gray-900">
                            <span x-show="lang !== 'bn'">{{ $step['en'] }}</span>
                            <span x-show="lang !== 'en'" class="text-emerald-700">{{ $step['bn'] }}</span>
                        </div>
                        <p x-show="lang !== 'bn'" class="mt-1.5 text-sm leading-relaxed text-gray-600">{{ $step['en_text'] }}</p>
                        <p x-show="lang !== 'en'" class="mt-1.5 text-sm leading-relaxed text-gray-800">{{ $step['bn_text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
