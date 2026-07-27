<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Gateways\PaymentGatewayManager;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Tenancy\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Tenant-facing billing. Invoice queries are tenant-scoped, so a tenant only
 * ever sees and pays its own invoices.
 */
class TenantBillingController extends Controller
{
    public function __construct(
        protected BillingService $billing,
        protected PaymentGatewayManager $gateways,
    ) {}

    public function index(): View
    {
        return view('billing.index', [
            'invoices' => Invoice::with('items')->latest()->paginate(15),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load('items', 'payments', 'coupon');

        return view('billing.show', [
            'invoice'  => $invoice,
            'gateways' => $this->gateways->available(),
        ]);
    }

    public function pdf(Invoice $invoice): Response
    {
        $invoice->load('items', 'coupon');

        return Pdf::loadView('billing.invoice_pdf', [
            'invoice' => $invoice,
            'tenant'  => app(TenantContext::class)->get(),
        ])->stream("invoice-{$invoice->number}.pdf");
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($invoice->isPaid()) {
            return back()->with('status', 'This invoice is already paid.');
        }

        $data = $request->validate([
            'gateway' => ['required', 'in:'.implode(',', array_keys($this->gateways->available()))],
        ]);

        ['result' => $result] = $this->billing->pay($invoice, $data['gateway']);

        if ($result->redirectUrl) {
            return redirect()->away($result->redirectUrl);
        }

        if ($result->succeeded) {
            return redirect()->route('billing.show', $invoice)->with('status', 'Payment received — thank you!');
        }

        return back()->withErrors(['gateway' => $result->message ?? 'Payment failed. Please try again.']);
    }
}
