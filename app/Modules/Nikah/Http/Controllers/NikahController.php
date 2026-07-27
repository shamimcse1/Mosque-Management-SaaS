<?php

namespace App\Modules\Nikah\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Nikah\Http\Requests\NikahRequest;
use App\Modules\Nikah\Models\NikahRecord;
use App\Modules\Prayer\Support\HijriDate;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\BanglaDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NikahController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function index(): View
    {
        return view('nikah.index', [
            'records' => NikahRecord::withCount('witnesses')->latest('nikah_date')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('nikah.create', ['record' => new NikahRecord(['status' => 'registered', 'nikah_date' => now()])]);
    }

    public function store(NikahRequest $request): RedirectResponse
    {
        $record = NikahRecord::create($request->validated());

        // Human-friendly, tenant-unique certificate number.
        $record->update([
            'certificate_no' => 'NIK-'.$record->nikah_date->format('Y').'-'.str_pad((string) $record->id, 5, '0', STR_PAD_LEFT),
        ]);

        return redirect()->route('nikah.show', $record)->with('status', 'Nikah recorded.');
    }

    public function show(NikahRecord $nikah): View
    {
        $nikah->load('witnesses');

        return view('nikah.show', ['record' => $nikah]);
    }

    public function edit(NikahRecord $nikah): View
    {
        return view('nikah.edit', ['record' => $nikah]);
    }

    public function update(NikahRequest $request, NikahRecord $nikah): RedirectResponse
    {
        $nikah->update($request->validated());

        return redirect()->route('nikah.show', $nikah)->with('status', 'Nikah updated.');
    }

    public function destroy(NikahRecord $nikah): RedirectResponse
    {
        $nikah->delete();

        return redirect()->route('nikah.index')->with('status', 'Nikah record removed.');
    }

    public function certificate(NikahRecord $nikah): Response
    {
        $nikah->load('witnesses');

        $tenant = $this->context->get();
        $tz = $tenant?->timezone ?? config('app.timezone');

        $pdf = Pdf::loadView('nikah.certificate', [
            'record' => $nikah,
            'tenant' => $tenant,
            'hijri'  => HijriDate::format($nikah->nikah_date, $tz),
            'bangla' => BanglaDate::format($nikah->nikah_date, $tz),
        ])
            ->setPaper('a4', 'landscape')
            // Embed only the glyphs actually used. Without this the full Bengali,
            // Arabic and DejaVu font programs (~1.4MB) are embedded, which is what
            // made the certificate slow to open in the browser's PDF viewer.
            ->setOption(['isFontSubsettingEnabled' => true]);

        return $pdf->download("nikah-certificate-{$nikah->certificate_no}.pdf");
    }
}
