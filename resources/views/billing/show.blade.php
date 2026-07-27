<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">Invoice {{ $invoice->number }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('billing.pdf', $invoice) }}" target="_blank" class="text-sm text-emerald-700 hover:underline">Download PDF ↗</a>
                <a href="{{ route('billing.index') }}" class="text-sm text-gray-600 hover:underline">← Back</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif
            @error('gateway') <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-3 text-sm">{{ $message }}</div> @enderror

            <div class="bg-white shadow-sm rounded-lg p-6">
                <div class="flex justify-between items-start mb-6">
                    <div class="text-sm text-gray-500">
                        Period {{ optional($invoice->period_start)->format('d M') }} – {{ optional($invoice->period_end)->format('d M Y') }}
                    </div>
                    @php($c = ['paid'=>'bg-emerald-100 text-emerald-800','pending'=>'bg-amber-100 text-amber-800'][$invoice->status] ?? 'bg-gray-100 text-gray-600')
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $c }}">{{ ucfirst($invoice->status) }}</span>
                </div>

                <table class="w-full text-sm mb-4">
                    @foreach ($invoice->items as $item)
                        <tr class="border-b border-gray-50">
                            <td class="py-2">{{ $item->description }}</td>
                            <td class="py-2 text-right">{{ $invoice->currency }} {{ number_format($item->lineTotal(), 2) }}</td>
                        </tr>
                    @endforeach
                </table>
                <div class="ml-auto w-full sm:w-64 text-sm space-y-1">
                    <div class="flex justify-between"><span class="text-gray-500">Subtotal</span><span>{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</span></div>
                    @if ((float) $invoice->discount > 0)
                        <div class="flex justify-between text-emerald-700"><span>Discount</span><span>− {{ $invoice->currency }} {{ number_format((float) $invoice->discount, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between font-semibold border-t pt-1"><span>Total</span><span>{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</span></div>
                </div>
            </div>

            @unless ($invoice->isPaid())
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800 mb-3 text-sm">Pay this invoice</h3>
                    <form action="{{ route('billing.pay', $invoice) }}" method="POST" class="flex items-end gap-3">
                        @csrf
                        <div>
                            <label class="block text-xs text-gray-500">Method</label>
                            <select name="gateway" class="mt-1 border-gray-300 rounded-lg text-sm">
                                @foreach ($gateways as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-primary-button>Pay {{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</x-primary-button>
                    </form>
                    <p class="text-xs text-gray-400 mt-2">Real gateways (Stripe, SSLCommerz, bKash, Nagad) plug in behind the same button.</p>
                </div>
            @else
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-4 text-sm">
                    Paid on {{ optional($invoice->paid_at)->format('d M Y') }}. Thank you!
                </div>
            @endunless
        </div>
    </div>
</x-app-layout>
