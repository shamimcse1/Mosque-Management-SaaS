<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #1f2937; font-size: 13px; margin: 0; padding: 44px; }
        .top { display: flex; justify-content: space-between; border-bottom: 2px solid #1F6F54; padding-bottom: 16px; }
        .top h1 { color: #1F6F54; margin: 0; font-size: 22px; }
        .muted { color: #6b7280; font-size: 12px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 28px; }
        table.items th { text-align: left; text-transform: uppercase; font-size: 10px; color: #6b7280; border-bottom: 1px solid #d1d5db; padding: 8px 0; }
        table.items td { padding: 8px 0; border-bottom: 1px solid #f3f4f6; }
        td.amt { text-align: right; }
        .totals { width: 260px; margin-left: auto; margin-top: 16px; }
        .totals td { padding: 4px 0; }
        .totals .grand td { font-weight: bold; border-top: 1px solid #9ca3af; font-size: 15px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: bold; }
        .paid { background: #d1fae5; color: #065f46; }
        .pending { background: #fef3c7; color: #92400e; }
        .footer { margin-top: 44px; color: #9ca3af; font-size: 10px; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 12px; }
    </style>
</head>
<body>
    <table style="width:100%"><tr>
        <td style="vertical-align:top;"><h1 style="color:#1F6F54;margin:0;">{{ $tenant->name ?? 'Mosque' }}</h1><div class="muted">Subscription invoice</div></td>
        <td style="vertical-align:top;text-align:right;">
            <div style="font-size:16px;font-weight:bold;">{{ $invoice->number }}</div>
            <div class="badge {{ $invoice->isPaid() ? 'paid' : 'pending' }}">{{ strtoupper($invoice->status) }}</div>
            <div class="muted" style="margin-top:6px;">Due {{ optional($invoice->due_at)->format('d M Y') }}</div>
        </td>
    </tr></table>

    <div style="margin-top:16px;" class="muted">
        Period: {{ optional($invoice->period_start)->format('d M Y') }} – {{ optional($invoice->period_end)->format('d M Y') }}
    </div>

    <table class="items">
        <thead><tr><th>Description</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr><td>{{ $item->description }}@if($item->quantity > 1) × {{ $item->quantity }}@endif</td><td class="amt">{{ $invoice->currency }} {{ number_format($item->lineTotal(), 2) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="amt">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
        @if ((float) $invoice->discount > 0)
            <tr><td style="color:#065f46;">Discount {{ $invoice->coupon ? "({$invoice->coupon->code})" : '' }}</td><td class="amt" style="color:#065f46;">− {{ $invoice->currency }} {{ number_format((float) $invoice->discount, 2) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="amt">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td></tr>
    </table>

    <div class="footer">Generated {{ now()->format('d M Y') }} · {{ $tenant->name ?? '' }}</div>
</body>
</html>
