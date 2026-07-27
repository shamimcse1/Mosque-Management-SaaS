@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="income_category_id" value="Category" />
        <select id="income_category_id" name="income_category_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="">— None —</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(old('income_category_id', $income->income_category_id) == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('income_category_id')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="source" value="Source" />
        <x-text-input id="source" name="source" class="mt-1 block w-full" :value="old('source', $income->source)" />
        <x-input-error :messages="$errors->get('source')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="amount" value="Amount" />
        <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" :value="old('amount', $income->amount)" required />
        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="method" value="Method" />
        <select id="method" name="method" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Finance\Models\Income::METHODS as $m)
                <option value="{{ $m }}" @selected(old('method', $income->method) === $m)>{{ ucfirst($m) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="received_at" value="Date received" />
        <x-text-input id="received_at" name="received_at" type="date" class="mt-1 block w-full" :value="old('received_at', optional($income->received_at)->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('received_at')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="reference" value="Reference (optional)" />
        <x-text-input id="reference" name="reference" class="mt-1 block w-full" :value="old('reference', $income->reference)" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="note" value="Note" />
        <textarea id="note" name="note" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('note', $income->note) }}</textarea>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('finance.incomes.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
