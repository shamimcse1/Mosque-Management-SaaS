@php($tab = $tab ?? '')
<div class="bg-white shadow-sm rounded-lg p-1 inline-flex text-sm">
    <a href="{{ route('finance.reports.profit_loss') }}"
       class="px-4 py-2 rounded-md {{ $tab === 'report' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
        Profit &amp; Loss
    </a>
    <a href="{{ route('finance.incomes.index') }}"
       class="px-4 py-2 rounded-md {{ $tab === 'income' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
        Income
    </a>
    <a href="{{ route('finance.expenses.index') }}"
       class="px-4 py-2 rounded-md {{ $tab === 'expense' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
        Expenses
    </a>
</div>
