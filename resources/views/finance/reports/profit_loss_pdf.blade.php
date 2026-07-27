<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #1f2937; font-size: 12px; margin: 0; padding: 40px; }
        .header { border-bottom: 3px solid #1F6F54; padding-bottom: 14px; margin-bottom: 8px; }
        .header h1 { color: #1F6F54; margin: 0; font-size: 20px; }
        .header .sub { color: #6b7280; font-size: 11px; margin-top: 3px; }
        h2 { font-size: 14px; margin: 20px 0 6px; }
        .period { color: #6b7280; font-size: 11px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th { text-align: left; text-transform: uppercase; font-size: 10px; color: #6b7280;
             border-bottom: 1px solid #d1d5db; padding: 6px 0; }
        td { padding: 5px 0; border-bottom: 1px solid #f3f4f6; }
        td.amt { text-align: right; }
        tr.total td { font-weight: bold; border-top: 1px solid #9ca3af; border-bottom: none; }
        .income .total td { color: #1F6F54; }
        .expense .total td { color: #b91c1c; }
        .net { margin-top: 20px; background: #E8F1EE; border-radius: 6px; padding: 14px 18px; }
        .net table td { border: none; padding: 0; }
        .net .label { font-weight: bold; color: #1F6F54; }
        .net .value { text-align: right; font-size: 18px; font-weight: bold; }
        .footer { margin-top: 36px; color: #9ca3af; font-size: 10px; text-align: center;
                  border-top: 1px solid #e5e7eb; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tenant->name ?? 'Mosque' }}</h1>
        <div class="sub">Profit &amp; Loss Statement</div>
    </div>
    <div class="period">{{ $report['from']->format('d F Y') }} — {{ $report['to']->format('d F Y') }}</div>

    <div class="income">
        <h2 style="color:#1F6F54;">Income</h2>
        <table>
            <tr><th>Category</th><th style="text-align:right;">Amount</th></tr>
            @forelse ($report['income_lines'] as $name => $amt)
                <tr><td>{{ $name }}</td><td class="amt">{{ $report['currency'] }} {{ number_format($amt, 2) }}</td></tr>
            @empty
                <tr><td colspan="2" style="color:#9ca3af;">No income in this period.</td></tr>
            @endforelse
            <tr class="total"><td>Total Income</td><td class="amt">{{ $report['currency'] }} {{ number_format($report['income_total'], 2) }}</td></tr>
        </table>
    </div>

    <div class="expense">
        <h2 style="color:#b91c1c;">Expenses</h2>
        <table>
            <tr><th>Category</th><th style="text-align:right;">Amount</th></tr>
            @forelse ($report['expense_lines'] as $name => $amt)
                <tr><td>{{ $name }}</td><td class="amt">{{ $report['currency'] }} {{ number_format($amt, 2) }}</td></tr>
            @empty
                <tr><td colspan="2" style="color:#9ca3af;">No expenses in this period.</td></tr>
            @endforelse
            <tr class="total"><td>Total Expenses</td><td class="amt">{{ $report['currency'] }} {{ number_format($report['expense_total'], 2) }}</td></tr>
        </table>
    </div>

    <div class="net">
        <table>
            <tr>
                <td class="label">Net {{ $report['net'] >= 0 ? 'Surplus' : 'Deficit' }}</td>
                <td class="value" style="color:{{ $report['net'] >= 0 ? '#1F6F54' : '#b91c1c' }};">
                    {{ $report['currency'] }} {{ number_format($report['net'], 2) }}
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Computer-generated statement · {{ $tenant->name ?? '' }} · {{ now()->format('d M Y, H:i') }}
    </div>
</body>
</html>
