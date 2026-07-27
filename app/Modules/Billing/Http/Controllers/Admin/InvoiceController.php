<?php

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Super-Admin invoice management. Runs on the central domain with no tenant
 * context, so Invoice queries are unscoped and span all tenants.
 */
class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoices,
        protected BillingService $billing,
    ) {}

    public function index(Request $request): View
    {
        $invoices = Invoice::query()
            ->with('tenant')
            ->when($request->string('status')->toString(), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('platform.billing.invoices.index', ['invoices' => $invoices]);
    }

    public function create(): View
    {
        return view('platform.billing.invoices.create', [
            'tenants' => Tenant::with('subscription.plan')->orderBy('name')->get(),
            'coupons' => Coupon::where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tenant_id'   => ['required', 'exists:tenants,id'],
            'coupon_code' => ['nullable', 'string'],
        ]);

        $tenant = Tenant::with('subscription')->findOrFail($data['tenant_id']);

        if (! $tenant->subscription) {
            return back()->withErrors(['tenant_id' => 'This tenant has no subscription to invoice.']);
        }

        $coupon = $data['coupon_code']
            ? Coupon::where('code', $data['coupon_code'])->first()
            : null;

        $invoice = $this->invoices->generateForSubscription($tenant->subscription, $coupon);

        return redirect()->route('platform.invoices.show', $invoice)
            ->with('status', "Invoice {$invoice->number} generated.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load('tenant', 'items', 'payments', 'coupon');

        return view('platform.billing.invoices.show', ['invoice' => $invoice]);
    }

    /** Record a manual (offline) payment and activate the subscription. */
    public function markPaid(Invoice $invoice): RedirectResponse
    {
        if ($invoice->isPaid()) {
            return back()->with('status', 'Invoice is already paid.');
        }

        $this->billing->pay($invoice, 'manual', ['reference' => 'ADMIN-MANUAL']);

        return back()->with('status', "Invoice {$invoice->number} marked paid.");
    }
}
