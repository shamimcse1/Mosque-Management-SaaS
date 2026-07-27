@extends('public.layout')

@section('title', 'Fundraising')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Our Appeals</h1>
        <p class="mt-1 text-sm text-gray-500">Support {{ $tenant?->name }} — every contribution counts.</p>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @forelse ($campaigns as $c)
            @php($pct = $c->progressPercent())
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="font-semibold text-gray-900">{{ $c->title }}</h2>
                @if ($c->description)<p class="mt-1 text-sm leading-relaxed text-gray-600">{{ $c->description }}</p>@endif
                <div class="mt-4">
                    <div class="flex items-baseline justify-between text-sm">
                        <span class="font-semibold text-emerald-700">@money($c->raisedAmount())</span>
                        <span class="text-gray-400">of @money($c->goal_amount)</span>
                    </div>
                    <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-gray-100">
                        <div class="h-2.5 rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
                    </div>
                    <div class="mt-1 text-xs text-gray-400">{{ $pct }}% funded</div>
                </div>
                @if ($tenant?->showsSection('donate'))
                    <a href="{{ route('public.donate') }}" class="mt-4 inline-flex rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Donate</a>
                @endif
            </div>
        @empty
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-10 text-center text-gray-400">No active appeals right now.</div>
        @endforelse
    </div>
@endsection
