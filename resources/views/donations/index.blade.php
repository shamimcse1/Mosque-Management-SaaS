<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Donations') }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('donations.zakat') }}" class="text-sm font-medium text-emerald-600 hover:underline">Zakat Calculator</a>
            @can('donations.manage')
                <a href="{{ route('donations.create') }}"
                   class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">
                    + Record Donation
                </a>
            @endcan
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">

            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-5 flex items-center justify-between">
                <div>
                    <div class="text-xs uppercase tracking-wide text-gray-500">Total (filtered)</div>
                    <div class="mt-1 text-2xl font-semibold text-gray-900">@money($total)</div>
                </div>
                <form method="GET" class="flex gap-3">
                    <select name="category" onchange="this.form.submit()" class="border-gray-300 rounded-lg shadow-sm text-sm">
                        <option value="">All categories</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <select name="method" onchange="this.form.submit()" class="border-gray-300 rounded-lg shadow-sm text-sm">
                        <option value="">All methods</option>
                        @foreach (['cash', 'online'] as $m)
                            <option value="{{ $m }}" @selected(request('method') === $m)>{{ ucfirst($m) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Filter</button>
                    @if (request()->filled('category') || request()->filled('method'))
                        <a href="{{ route('donations.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:underline">Clear</a>
                    @endif
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Receipt #</th>
                            <th class="px-6 py-3">Donor</th>
                            <th class="px-6 py-3">Category</th>
                            <th class="px-6 py-3">Method</th>
                            <th class="px-6 py-3 text-right">Amount</th>
                            <th class="px-6 py-3">Date</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($donations as $d)
                            <tr>
                                <td class="px-6 py-3 font-mono text-xs text-gray-600">{{ $d->receipt_no ?: '—' }}</td>
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $d->donorLabel() }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $d->category?->name ?? '—' }}</td>
                                <td class="px-6 py-3 text-gray-600 capitalize">{{ $d->method }}</td>
                                <td class="px-6 py-3 text-right font-semibold text-gray-900">@money($d->amount)</td>
                                <td class="px-6 py-3 text-gray-600">{{ $d->received_at->format('d M Y') }}</td>
                                <td class="px-6 py-3 text-right space-x-3 whitespace-nowrap">
                                    <a href="{{ route('donations.receipt', $d) }}" target="_blank" class="text-gray-700 hover:underline">Receipt</a>
                                    @can('donations.manage')
                                        <a href="{{ route('donations.edit', $d) }}" class="text-emerald-700 hover:underline">Edit</a>
                                        <form action="{{ route('donations.destroy', $d) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Remove this donation?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Delete</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-4">
                                @if (request()->filled('category') || request()->filled('method'))
                                    <x-empty-state icon="inbox" title="No donations match your filters"
                                        description="Try a different category or method, or clear the filters."
                                        :action="route('donations.index')" action-label="Clear filters" action-icon="reset" />
                                @else
                                    <x-empty-state icon="cash" title="No donations recorded yet"
                                        description="Record your first donation to start tracking contributions and issuing receipts."
                                        :action="route('donations.create')" action-label="Record Donation"
                                        :can="auth()->user()->can('donations.manage')" />
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                <div class="p-4">{{ $donations->links() }}</div>
            </div>
        </div>
</x-app-layout>
