<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-gray-900">{{ __('Finance') }}</h2>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
        <div class="flex items-center justify-between">
            @include('finance._tabs', ['tab' => 'expense'])
                @can('finance.manage')
                    <a href="{{ route('finance.expenses.create') }}"
                       class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">
                        + Add Expense
                    </a>
                @endcan
            </div>

            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-5 flex items-center justify-between">
                <div class="text-xs uppercase tracking-wide text-gray-500">Total expense (filtered)</div>
                <div class="text-2xl font-semibold text-red-700">@money($total)</div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg">
                <form method="GET" class="p-4 border-b">
                    <select name="category" class="border-gray-300 rounded-lg shadow-sm text-sm" onchange="this.form.submit()">
                        <option value="">All categories</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </form>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Payee</th><th class="px-6 py-3">Category</th>
                            <th class="px-6 py-3">Method</th><th class="px-6 py-3 text-right">Amount</th>
                            <th class="px-6 py-3">Date</th><th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($expenses as $e)
                            <tr>
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $e->payee ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $e->category?->name ?? '—' }}</td>
                                <td class="px-6 py-3 text-gray-600 capitalize">{{ $e->method }}</td>
                                <td class="px-6 py-3 text-right font-semibold text-gray-900">@money($e->amount)</td>
                                <td class="px-6 py-3 text-gray-600">{{ $e->spent_at->format('d M Y') }}</td>
                                <td class="px-6 py-3 text-right space-x-3">
                                    @can('finance.manage')
                                        <a href="{{ route('finance.expenses.edit', $e) }}" class="text-emerald-700 hover:underline">Edit</a>
                                        <form action="{{ route('finance.expenses.destroy', $e) }}" method="POST" class="inline" onsubmit="return confirm('Remove?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Delete</button>
                                        </form>
                                    @else — @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-4">
                                @if (request()->filled('category'))
                                    <x-empty-state icon="inbox" title="No expenses match this filter"
                                        description="Try a different category, or clear the filter."
                                        :action="route('finance.expenses.index')" action-label="Clear filter" action-icon="reset" />
                                @else
                                    <x-empty-state icon="cash" title="No expenses recorded yet"
                                        description="Log expense entries to build your financial reports."
                                        :action="route('finance.expenses.create')" action-label="Add Expense"
                                        :can="auth()->user()->can('finance.manage')" />
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-4">{{ $expenses->links() }}</div>
            </div>
        </div>
</x-app-layout>
