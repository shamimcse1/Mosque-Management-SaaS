<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Member ID — {{ $member->name }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f1f5f9; display: flex; justify-content: center; padding: 40px; }
        .card { width: 340px; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,.12); background: #fff; }
        .head { background: linear-gradient(135deg,#059669,#0d9488); color: #fff; padding: 18px 20px; }
        .head .m { font-size: 11px; text-transform: uppercase; letter-spacing: 2px; opacity: .85; }
        .head .n { font-size: 20px; font-weight: 700; margin-top: 2px; }
        .body { padding: 20px; display: flex; gap: 16px; }
        .info { flex: 1; font-size: 13px; color: #334155; }
        .info .row { margin-bottom: 8px; }
        .info .k { color: #94a3b8; font-size: 11px; text-transform: uppercase; }
        .qr { width: 120px; }
        .qr svg { width: 120px; height: 120px; }
        .foot { background: #f8fafc; padding: 10px 20px; font-size: 10px; color: #94a3b8; text-align: center; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div>
        <div class="card">
            <div class="head">
                <div class="m">Member ID</div>
                <div class="n">{{ $member->name }}</div>
            </div>
            <div class="body">
                <div class="info">
                    <div class="row"><div class="k">Member #</div>{{ $member->membership_no ?: '—' }}</div>
                    <div class="row"><div class="k">Phone</div>{{ $member->phone ?: '—' }}</div>
                    <div class="row"><div class="k">Status</div>{{ ucfirst($member->status) }}</div>
                    <div class="row"><div class="k">Mosque</div>{{ $tenant?->name }}</div>
                </div>
                <div class="qr">{!! $qr !!}</div>
            </div>
            <div class="foot">{{ $tenant?->name }} · Present this card at the mosque office</div>
        </div>
        <div class="no-print" style="text-align:center;margin-top:16px;">
            <button onclick="window.print()" style="background:#059669;color:#fff;border:0;border-radius:8px;padding:8px 18px;font-size:14px;cursor:pointer;">Print card</button>
        </div>
    </div>
</body>
</html>
