@extends('public.layout')

@section('title', 'Hijri Calendar')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Hijri Calendar</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $month->format('F Y') }} · Gregorian &amp; Hijri dates.</p>
    </section>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-400">
                <tr><th class="px-6 py-3">Date</th><th class="px-6 py-3">Day</th><th class="px-6 py-3">Hijri</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach ($days as $d)
                    <tr class="{{ $d['date']->isFriday() ? 'bg-amber-50' : '' }}">
                        <td class="px-6 py-2.5 font-medium text-gray-900">{{ $d['date']->format('d M') }}</td>
                        <td class="px-6 py-2.5 text-gray-500">{{ $d['date']->format('l') }}</td>
                        <td class="px-6 py-2.5 text-emerald-700">{{ $d['hijri'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
