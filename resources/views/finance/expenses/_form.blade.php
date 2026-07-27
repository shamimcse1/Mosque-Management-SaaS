@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="expense_category_id" value="Category" />
        <select id="expense_category_id" name="expense_category_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="">— None —</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(old('expense_category_id', $expense->expense_category_id) == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('expense_category_id')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="payee" value="Payee" />
        <x-text-input id="payee" name="payee" class="mt-1 block w-full" :value="old('payee', $expense->payee)" />
        <x-input-error :messages="$errors->get('payee')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="amount" value="Amount" />
        <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" :value="old('amount', $expense->amount)" required />
        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="method" value="Method" />
        <select id="method" name="method" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Finance\Models\Expense::METHODS as $m)
                <option value="{{ $m }}" @selected(old('method', $expense->method) === $m)>{{ ucfirst($m) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="spent_at" value="Date spent" />
        <x-text-input id="spent_at" name="spent_at" type="date" class="mt-1 block w-full" :value="old('spent_at', optional($expense->spent_at)->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('spent_at')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="reference" value="Reference (optional)" />
        <x-text-input id="reference" name="reference" class="mt-1 block w-full" :value="old('reference', $expense->reference)" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="note" value="Note" />
        <textarea id="note" name="note" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('note', $expense->note) }}</textarea>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('finance.expenses.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
