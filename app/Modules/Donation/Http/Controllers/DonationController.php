<?php

namespace App\Modules\Donation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Donation\Http\Requests\DonationRequest;
use App\Modules\Donation\Models\Donation;
use App\Modules\Donation\Models\DonationCategory;
use App\Modules\Member\Models\Member;
use App\Modules\Tenancy\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function index(Request $request): View
    {
        $query = Donation::query()
            ->with(['category', 'member'])
            ->when($request->integer('category'), fn ($q, $id) => $q->where('donation_category_id', $id))
            ->when($request->string('method')->toString(), fn ($q, $m) => $q->where('method', $m));

        $total = (clone $query)->sum('amount');

        return view('donations.index', [
            'donations'  => $query->latest('received_at')->paginate(15)->withQueryString(),
            'total'      => $total,
            'categories' => $this->categories(),
        ]);
    }

    public function create(): View
    {
        return view('donations.create', [
            'donation'   => new Donation(['received_at' => now(), 'method' => Donation::METHOD_CASH]),
            'categories' => $this->categories(),
            'members'    => Member::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(DonationRequest $request): RedirectResponse
    {
        $donation = Donation::create($request->validated() + [
            'currency' => $this->context->get()?->currency ?? 'BDT',
        ]);

        // Human-friendly, tenant-unique receipt number.
        $donation->update([
            'receipt_no' => 'RCPT-'.$donation->received_at->format('Y').'-'.str_pad((string) $donation->id, 5, '0', STR_PAD_LEFT),
        ]);

        return redirect()->route('donations.index')->with('status', 'Donation recorded.');
    }

    public function edit(Donation $donation): View
    {
        return view('donations.edit', [
            'donation'   => $donation,
            'categories' => $this->categories(),
            'members'    => Member::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(DonationRequest $request, Donation $donation): RedirectResponse
    {
        $donation->update($request->validated());

        return redirect()->route('donations.index')->with('status', 'Donation updated.');
    }

    public function destroy(Donation $donation): RedirectResponse
    {
        $donation->delete();

        return redirect()->route('donations.index')->with('status', 'Donation removed.');
    }

    /**
     * Stream a PDF receipt (exercises the DomPDF foundation).
     */
    public function receipt(Donation $donation): Response
    {
        $donation->load('category', 'member');

        $pdf = Pdf::loadView('donations.receipt', [
            'donation' => $donation,
            'tenant'   => $this->context->get(),
        ]);

        return $pdf->stream("receipt-{$donation->receipt_no}.pdf");
    }

    protected function categories()
    {
        return DonationCategory::where('is_active', true)->orderBy('sort_order')->get();
    }
}
