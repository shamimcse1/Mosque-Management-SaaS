<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #1f2937; font-size: 11px; margin: 0; }
        .head { border-bottom: 2px solid #047857; padding-bottom: 8px; margin-bottom: 12px; }
        .head h1 { color: #065f46; font-size: 18px; margin: 0; }
        .head .sub { color: #6b7280; font-size: 11px; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #ecfdf5; color: #065f46; text-align: left; padding: 5px 6px; font-size: 10px; text-transform: uppercase; border-bottom: 1px solid #a7f3d0; }
        td { padding: 4px 6px; border-bottom: 1px solid #f3f4f6; }
        td.day { color: #6b7280; }
        tr.friday td { background: #fffbeb; }
        .num { text-align: right; }
        .foot { margin-top: 12px; color: #9ca3af; font-size: 9px; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $tenant?->name }} — Prayer Timetable</h1>
        <div class="sub">{{ $month->format('F Y') }} · Adhan times</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th><th>Day</th>
                <th class="num">Fajr</th><th class="num">Sunrise</th><th class="num">Dhuhr</th>
                <th class="num">Asr</th><th class="num">Maghrib</th><th class="num">Isha</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($days as $d)
                @php($isFri = $d['date']->dayOfWeek === \Carbon\Carbon::FRIDAY)
                <tr class="{{ $isFri ? 'friday' : '' }}">
                    <td>{{ $d['date']->format('d M') }}</td>
                    <td class="day">{{ $d['date']->format('D') }}</td>
                    <td class="num">{{ $d['prayers']['fajr']['azan']->format('g:i A') }}</td>
                    <td class="num">{{ $d['sunrise']->format('g:i A') }}</td>
                    <td class="num">{{ $d['prayers']['dhuhr']['azan']->format('g:i A') }}</td>
                    <td class="num">{{ $d['prayers']['asr']['azan']->format('g:i A') }}</td>
                    <td class="num">{{ $d['prayers']['maghrib']['azan']->format('g:i A') }}</td>
                    <td class="num">{{ $d['prayers']['isha']['azan']->format('g:i A') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="foot">Generated {{ now()->format('d M Y') }} · Times are adhan (call to prayer). Please confirm iqamah times at the mosque.</div>
</body>
</html>
