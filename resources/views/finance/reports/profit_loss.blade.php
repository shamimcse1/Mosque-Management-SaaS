<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-gray-900">{{ __('Finance') }}</h2>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
        @include('finance._tabs', ['tab' => 'report'])

            <div class="bg-white shadow-sm rounded-lg p-4">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-xs text-gray-500">From</label>
                        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="mt-1 border-gray-300 rounded-lg shadow-sm text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500">To</label>
                        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="mt-1 border-gray-300 rounded-lg shadow-sm text-sm" />
                    </div>
                    <x-primary-button>Apply</x-primary-button>
                    <a href="{{ route('finance.reports.profit_loss_pdf', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                       target="_blank" class="ms-auto text-sm text-emerald-700 hover:underline">Download PDF ↗</a>
                </form>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-semibold text-gray-800 mb-1">Profit &amp; Loss</h3>
                <p class="text-xs text-gray-500 mb-5">{{ $from->format('d M Y') }} — {{ $to->format('d M Y') }}</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <div class="text-xs uppercase tracking-wide text-emerald-700 font-semibold mb-2">Income</div>
                        <table class="w-full text-sm">
                            @forelse ($report['income_lines'] as $name => $amt)
                                <tr class="border-b border-gray-50">
                                    <td class="py-1.5 text-gray-700">{{ $name }}</td>
                                    <td class="py-1.5 text-right text-gray-900">@money($amt)</td>
                                </tr>
                            @empty
                                <tr><td class="py-1.5 text-gray-400">No income</td></tr>
                            @endforelse
                            <tr class="font-semibold">
                                <td class="py-2">Total Income</td>
                                <td class="py-2 text-right text-emerald-700">@money($report['income_total'])</td>
                            </tr>
                        </table>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-red-700 font-semibold mb-2">Expenses</div>
                        <table class="w-full text-sm">
                            @forelse ($report['expense_lines'] as $name => $amt)
                                <tr class="border-b border-gray-50">
                                    <td class="py-1.5 text-gray-700">{{ $name }}</td>
                                    <td class="py-1.5 text-right text-gray-900">@money($amt)</td>
                                </tr>
                            @empty
                                <tr><td class="py-1.5 text-gray-400">No expenses</td></tr>
                            @endforelse
                            <tr class="font-semibold">
                                <td class="py-2">Total Expenses</td>
                                <td class="py-2 text-right text-red-700">@money($report['expense_total'])</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t flex items-center justify-between">
                    <span class="font-semibold text-gray-800">Net {{ $report['net'] >= 0 ? 'Surplus' : 'Deficit' }}</span>
                    <span class="text-2xl font-bold {{ $report['net'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                        @money($report['net'])
                    </span>
                </div>
            </div>
        </div>
</x-app-layout>
