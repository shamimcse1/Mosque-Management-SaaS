@extends('public.layout')
@section('title', 'Prayer Times')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-8 max-w-2xl mx-auto">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-emerald-800">Prayer Times</h1>
            @if ($schedule)
                <p class="text-gray-500 mt-1">{{ $schedule['date']->format('l, d M Y') }}</p>
                <p class="text-emerald-700 text-sm">{{ $schedule['hijri'] }}</p>
            @endif
        </div>

        @if ($schedule)
            <table class="w-full text-sm">
                <thead class="text-xs uppercase text-gray-400 text-left border-b">
                    <tr><th class="py-2">Prayer</th><th class="py-2 text-right">Azan</th><th class="py-2 text-right">Iqamah</th></tr>
                </thead>
                <tbody>
                    @foreach ($schedule['prayers'] as $name => $p)
                        <tr class="border-b border-gray-50">
                            <td class="py-3 capitalize font-medium text-gray-900">{{ $name }}</td>
                            <td class="py-3 text-right">{{ $p['azan']->format('g:i A') }}</td>
                            <td class="py-3 text-right text-gray-600">{{ $p['iqamah']->format('g:i A') }}</td>
                        </tr>
                    @endforeach
                    <tr class="text-gray-500">
                        <td class="py-3">Sunrise</td>
                        <td class="py-3 text-right" colspan="2">{{ $schedule['sunrise']->format('g:i A') }}</td>
                    </tr>
                    @if ($schedule['jummah'])
                        <tr class="text-gray-700 font-medium">
                            <td class="py-3">Jummah</td>
                            <td class="py-3 text-right" colspan="2">{{ $schedule['jummah']->format('g:i A') }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            <div class="mt-6 text-center">
                <a href="{{ route('public.timetable') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-50">
                    ⬇ Download this month's timetable (PDF)
                </a>
            </div>
        @else
            <p class="text-center text-gray-400">Prayer times are not configured yet.</p>
        @endif
    </section>
@endsection
