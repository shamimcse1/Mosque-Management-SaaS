<x-platform-layout title="Invoices">
    <x-slot:actions>
        <a href="{{ route('platform.invoices.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Generate Invoice
        </a>
    </x-slot:actions>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-400">
                        <th class="px-6 py-3">Number</th>
                        <th class="px-6 py-3">Mosque</th>
                        <th class="px-6 py-3 text-right">Total</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $invoice)
                        @php($badge = ['paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'void' => 'bg-slate-100 text-slate-500 ring-slate-500/20', 'draft' => 'bg-slate-100 text-slate-500 ring-slate-500/20'][$invoice->status] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20')
                        <tr class="cursor-pointer hover:bg-slate-50/60" onclick="window.location='{{ route('platform.invoices.show', $invoice) }}'">
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-600">{{ $invoice->number }}</td>
                            <td class="px-6 py-3.5 font-medium text-slate-900">{{ $invoice->tenant?->name }}</td>
                            <td class="px-6 py-3.5 text-right font-semibold text-slate-900">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                            <td class="px-6 py-3.5"><span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ring-1 ring-inset {{ $badge }}">{{ $invoice->status }}</span></td>
                            <td class="px-6 py-3.5 text-slate-500">{{ optional($invoice->due_at)->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-4">
                            <x-empty-state icon="document" title="No invoices yet"
                                description="Raise an invoice to bill a tenant for their subscription."
                                :action="route('platform.invoices.create')" action-label="New Invoice" />
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $invoices->links() }}</div>
    </div>
</x-platform-layout>
