@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="donation_category_id" value="Category" />
        <select id="donation_category_id" name="donation_category_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="">— None —</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(old('donation_category_id', $donation->donation_category_id) == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('donation_category_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="member_id" value="Member (optional)" />
        <select id="member_id" name="member_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="">— Not a member —</option>
            @foreach ($members as $m)
                <option value="{{ $m->id }}" @selected(old('member_id', $donation->member_id) == $m->id)>{{ $m->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('member_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="donor_name" value="Donor name (if not a member)" />
        <x-text-input id="donor_name" name="donor_name" class="mt-1 block w-full" :value="old('donor_name', $donation->donor_name)" />
        <x-input-error :messages="$errors->get('donor_name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="donor_phone" value="Donor phone" />
        <x-text-input id="donor_phone" name="donor_phone" class="mt-1 block w-full" :value="old('donor_phone', $donation->donor_phone)" />
        <x-input-error :messages="$errors->get('donor_phone')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="amount" value="Amount" />
        <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full"
                      :value="old('amount', $donation->amount)" required />
        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="method" value="Method" />
        <select id="method" name="method" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Donation\Models\Donation::methods() as $m)
                <option value="{{ $m }}" @selected(old('method', $donation->method) === $m)>{{ ucfirst($m) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('method')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="received_at" value="Date received" />
        <x-text-input id="received_at" name="received_at" type="date" class="mt-1 block w-full"
                      :value="old('received_at', optional($donation->received_at)->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('received_at')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="reference" value="Reference / txn (optional)" />
        <x-text-input id="reference" name="reference" class="mt-1 block w-full" :value="old('reference', $donation->reference)" />
        <x-input-error :messages="$errors->get('reference')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="note" value="Note" />
        <textarea id="note" name="note" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('note', $donation->note) }}</textarea>
        <x-input-error :messages="$errors->get('note')" class="mt-2" />
    </div>
</div>

<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('donations.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
