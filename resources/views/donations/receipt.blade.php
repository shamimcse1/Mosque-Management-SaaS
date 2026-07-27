<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #1f2937; font-size: 13px; margin: 0; padding: 40px; }
        .header { border-bottom: 3px solid #1F6F54; padding-bottom: 16px; margin-bottom: 24px; }
        .header h1 { color: #1F6F54; margin: 0; font-size: 22px; }
        .header .sub { color: #6b7280; font-size: 12px; margin-top: 4px; }
        .title { text-align: center; font-size: 15px; font-weight: bold; letter-spacing: 2px;
                 color: #374151; margin: 8px 0 24px; text-transform: uppercase; }
        table.meta { width: 100%; border-collapse: collapse; }
        table.meta td { padding: 7px 0; vertical-align: top; }
        table.meta td.label { color: #6b7280; width: 40%; }
        table.meta td.value { font-weight: bold; }
        .amount-box { margin-top: 24px; background: #E8F1EE; border-radius: 8px; padding: 18px 20px;
                      display: flex; justify-content: space-between; }
        .amount-box .lbl { color: #1F6F54; font-weight: bold; }
        .amount-box .amt { font-size: 22px; font-weight: bold; color: #1F6F54; text-align: right; }
        .footer { margin-top: 40px; color: #9ca3af; font-size: 11px; text-align: center;
                  border-top: 1px solid #e5e7eb; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tenant->name ?? 'Mosque' }}</h1>
        <div class="sub">Donation Receipt</div>
    </div>

    <div class="title">Official Receipt</div>

    <table class="meta">
        <tr><td class="label">Receipt No.</td><td class="value">{{ $donation->receipt_no ?: '—' }}</td></tr>
        <tr><td class="label">Date</td><td class="value">{{ $donation->received_at->format('d F Y') }}</td></tr>
        <tr><td class="label">Received From</td><td class="value">{{ $donation->donorLabel() }}</td></tr>
        @if ($donation->donor_phone)
            <tr><td class="label">Phone</td><td class="value">{{ $donation->donor_phone }}</td></tr>
        @endif
        <tr><td class="label">Category</td><td class="value">{{ $donation->category?->name ?? 'General' }}</td></tr>
        <tr><td class="label">Method</td><td class="value">{{ ucfirst($donation->method) }}</td></tr>
        @if ($donation->reference)
            <tr><td class="label">Reference</td><td class="value">{{ $donation->reference }}</td></tr>
        @endif
    </table>

    <div class="amount-box">
        <span class="lbl">Amount Received</span>
        <span class="amt">{{ $donation->currency }} {{ number_format((float) $donation->amount, 2) }}</span>
    </div>

    @if ($donation->note)
        <p style="margin-top:20px;color:#6b7280;"><strong>Note:</strong> {{ $donation->note }}</p>
    @endif

    <div class="footer">
        This is a computer-generated receipt and does not require a signature.<br>
        {{ $tenant->name ?? '' }} · Generated {{ now()->format('d M Y, H:i') }}
    </div>
</body>
</html>
