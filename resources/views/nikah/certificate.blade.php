<!DOCTYPE html>
@php($border = resource_path('images/nikah-certificate-border.jpg'))
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        @font-face {
            font-family: 'Noto Sans Bengali';
            font-style: normal;
            font-weight: normal;
            src: url("{{ resource_path('fonts/NotoSansBengali-Regular.ttf') }}") format("truetype");
        }
        @font-face {
            font-family: 'Noto Sans Bengali';
            font-style: normal;
            font-weight: bold;
            src: url("{{ resource_path('fonts/NotoSansBengali-Bold.ttf') }}") format("truetype");
        }
        @font-face {
            font-family: 'Noto Naskh Arabic';
            font-style: normal;
            font-weight: normal;
            src: url("{{ resource_path('fonts/NotoNaskhArabic-Regular.ttf') }}") format("truetype");
        }
        * { font-family: DejaVu Sans, sans-serif; }
        .bn { font-family: 'Noto Sans Bengali', 'DejaVu Sans', sans-serif; }
        .ar { font-family: 'Noto Naskh Arabic', 'DejaVu Sans', sans-serif; }
        body { color: #1f2937; font-size: 13px; margin: 0; padding: 0; }

        /* Full-bleed ornamental frame (A4 landscape = 297mm x 210mm). */
        .frame-bg { position: absolute; top: 0; left: 0; width: 297mm; height: 210mm; }

        /* Content lives inside the frame's clear inner area. */
        .content { position: absolute; top: 34mm; left: 44mm; right: 44mm; height: 120mm; text-align: center; }

        .bismillah { font-size: 30px; line-height: 1; color: #1F6F54; margin: 0 0 10px; }
        .mosque { color: #1F6F54; font-size: 24px; font-weight: bold; margin: 0; }
        .cert-no { color: #6b7280; font-size: 12px; margin-top: 3px; }
        .title { font-size: 20px; font-weight: bold; letter-spacing: 4px; color: #1F6F54;
                 text-transform: uppercase; margin: 14px 0 4px; }
        .rule { width: 90px; border-top: 2px solid #1F6F54; margin: 6px auto 18px; }

        table.parties { width: 100%; border-collapse: collapse; margin: 0 auto 16px; }
        table.parties td { width: 50%; vertical-align: top; padding: 6px 16px; text-align: center; }
        .party .label { color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; }
        .party .name { font-size: 18px; font-weight: bold; color: #111827; margin-top: 2px; }
        .party .parent { font-size: 11px; color: #6b7280; }

        table.meta { margin: 0 auto 8px; border-collapse: collapse; }
        table.meta td { padding: 3px 10px; font-size: 12px; }
        table.meta td.k { color: #6b7280; text-align: right; }
        table.meta td.v { font-weight: bold; text-align: left; color: #111827; }

        .witnesses { margin-top: 10px; font-size: 11px; }
        .witnesses .wlabel { color: #6b7280; text-transform: uppercase; letter-spacing: 1px; font-size: 10px; }

        table.sign { position: absolute; bottom: 0; left: 0; width: 100%; }
        table.sign td { text-align: center; padding-top: 22px; color: #6b7280; font-size: 11px; }
        table.sign .line { border-top: 1px solid #9ca3af; margin: 0 20px; padding-top: 4px; }

        table.sign td.reginfo { text-align: center; font-size: 10px; color: #9ca3af;
                                font-style: italic; padding-top: 0; padding-bottom: 14px; }
    </style>
</head>
<body>
    @if (is_file($border))
        <img class="frame-bg" src="{{ $border }}" alt="">
    @endif

    <div class="content">
        <div class="bismillah ar">&#xFDFD;</div>
        <h1 class="mosque">{{ $tenant->name ?? 'Mosque' }}</h1>
        <div class="cert-no">Certificate No. {{ $record->certificate_no }}</div>

        <div class="title">Nikah Certificate</div>
        <div class="rule"></div>

        <table class="parties">
            <tr>
                <td>
                    <div class="party">
                        <div class="label">Groom</div>
                        <div class="name">{{ $record->groom_name }}</div>
                        @if ($record->groom_father)<div class="parent">S/O {{ $record->groom_father }}</div>@endif
                    </div>
                </td>
                <td>
                    <div class="party">
                        <div class="label">Bride</div>
                        <div class="name">{{ $record->bride_name }}</div>
                        @if ($record->bride_father)<div class="parent">D/O {{ $record->bride_father }}</div>@endif
                    </div>
                </td>
            </tr>
        </table>

        <table class="meta">
            <tr>
                <td class="k">Date of Nikah</td><td class="v">{{ $record->nikah_date->format('d F Y') }}</td>
                @if (!empty($hijri))<td class="k">Hijri</td><td class="v">{{ $hijri }}</td>@endif
            </tr>
            <tr>
                @if (!empty($bangla))<td class="k">Bangla</td><td class="v bn">{{ $bangla }}</td>@endif
                @if ($record->mahr)<td class="k">Mahr (Dower)</td><td class="v bn">@money($record->mahr)</td>@endif
            </tr>
            @if ($record->location || $record->registrar)
            <tr>
                @if ($record->location)<td class="k">Location</td><td class="v">{{ $record->location }}</td>@endif
                @if ($record->registrar)<td class="k">Officiated by</td><td class="v">{{ $record->registrar }}</td>@endif
            </tr>
            @endif
        </table>

        <div class="witnesses">
            <table class="parties">
                <tr>
                    <td>
                        <div class="wlabel">Groom's Witnesses</div>
                        @forelse ($record->witnesses->where('side', 'groom') as $w)
                            <div>{{ $w->name }}</div>
                        @empty
                            <div style="color:#9ca3af;">—</div>
                        @endforelse
                    </td>
                    <td>
                        <div class="wlabel">Bride's Witnesses</div>
                        @forelse ($record->witnesses->where('side', 'bride') as $w)
                            <div>{{ $w->name }}</div>
                        @empty
                            <div style="color:#9ca3af;">—</div>
                        @endforelse
                    </td>
                </tr>
            </table>
        </div>

        <table class="sign">
            <tr>
                <td colspan="2" class="reginfo">Issued {{ now()->format('d M Y') }} &middot; Registered at {{ $tenant->name ?? 'this mosque' }}</td>
            </tr>
            <tr>
                <td><div class="line">Officiant / Registrar</div></td>
                <td><div class="line">Authorised Signature &amp; Seal</div></td>
            </tr>
        </table>
    </div>
</body>
</html>
