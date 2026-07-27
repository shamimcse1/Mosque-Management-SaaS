<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-gray-900">{{ __('Billing') }}</h2></x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Invoice</th><th class="px-6 py-3">Period</th>
                            <th class="px-6 py-3 text-right">Total</th><th class="px-6 py-3">Status</th><th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($invoices as $invoice)
                            <tr>
                                <td class="px-6 py-3 font-mono text-xs text-gray-700">{{ $invoice->number }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ optional($invoice->period_start)->format('d M') }} – {{ optional($invoice->period_end)->format('d M Y') }}</td>
                                <td class="px-6 py-3 text-right font-semibold">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                                <td class="px-6 py-3">
                                    @php($c = ['paid'=>'bg-emerald-100 text-emerald-800','pending'=>'bg-amber-100 text-amber-800'][$invoice->status] ?? 'bg-gray-100 text-gray-600')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $c }}">{{ ucfirst($invoice->status) }}</span>
                                </td>
                                <td class="px-6 py-3 text-right">
                                    <a href="{{ route('billing.show', $invoice) }}" class="font-medium text-emerald-600 hover:underline">
                                        {{ $invoice->isPaid() ? 'View' : 'Pay' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-4">
                                <x-empty-state icon="document" title="No invoices yet"
                                    description="Your subscription invoices will appear here once billing begins." />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
                <div class="p-4">{{ $invoices->links() }}</div>
            </div>
        </div>
</x-app-layout>
