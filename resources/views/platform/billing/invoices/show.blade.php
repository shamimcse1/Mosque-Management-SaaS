<x-platform-layout title="Invoice {{ $invoice->number }}">
    <x-slot:actions>
        <a href="{{ route('platform.invoices.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back</a>
    </x-slot:actions>

    <div class="mx-auto max-w-2xl space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="mb-6 flex items-start justify-between">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-400">Billed to</div>
                    <div class="mt-0.5 text-lg font-semibold text-slate-900">{{ $invoice->tenant?->name }}</div>
                </div>
                <div class="text-right">
                    @php($badge = ['paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20'][$invoice->status] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20')
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ring-1 ring-inset {{ $badge }}">{{ $invoice->status }}</span>
                    <div class="mt-1 text-xs text-slate-400">Due {{ optional($invoice->due_at)->format('d M Y') }}</div>
                </div>
            </div>

            <table class="w-full text-sm">
                <thead><tr class="border-b border-slate-100 text-left text-xs uppercase tracking-wide text-slate-400"><th class="py-2">Description</th><th class="py-2 text-right">Amount</th></tr></thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr class="border-b border-slate-50"><td class="py-2.5 text-slate-700">{{ $item->description }}@if($item->quantity > 1) × {{ $item->quantity }}@endif</td><td class="py-2.5 text-right text-slate-900">{{ $invoice->currency }} {{ number_format($item->lineTotal(), 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>

            <div class="ml-auto mt-4 w-full space-y-1.5 text-sm sm:w-64">
                <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="text-slate-700">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</span></div>
                @if ((float) $invoice->discount > 0)
                    <div class="flex justify-between text-emerald-600"><span>Discount {{ $invoice->coupon ? "({$invoice->coupon->code})" : '' }}</span><span>− {{ $invoice->currency }} {{ number_format((float) $invoice->discount, 2) }}</span></div>
                @endif
                <div class="flex justify-between border-t border-slate-200 pt-1.5 text-base font-semibold text-slate-900"><span>Total</span><span>{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</span></div>
            </div>
        </div>

        @unless ($invoice->isPaid())
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <form action="{{ route('platform.invoices.mark_paid', $invoice) }}" method="POST">@csrf
                    <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Mark as paid (manual)</button>
                </form>
                <span class="text-xs text-slate-400">Records an offline payment and activates the subscription.</span>
            </div>
        @endunless

        @if ($invoice->payments->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-2 text-sm font-semibold text-slate-800">Payments</h3>
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($invoice->payments as $p)
                        <li class="flex justify-between py-2"><span class="text-slate-500">{{ ucfirst($p->gateway) }} · {{ $p->reference }}</span><span class="{{ $p->succeeded() ? 'text-emerald-600' : 'text-slate-500' }} capitalize">{{ $p->status }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-platform-layout>
