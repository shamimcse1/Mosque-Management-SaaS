@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="name" value="Asset name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $asset->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="category" value="Category" />
        <select id="category" name="category" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Asset\Models\Asset::CATEGORIES as $c)
                <option value="{{ $c }}" @selected(old('category', $asset->category) === $c)>{{ ucwords(str_replace('_', ' ', $c)) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="serial_no" value="Serial number" />
        <x-text-input id="serial_no" name="serial_no" class="mt-1 block w-full" :value="old('serial_no', $asset->serial_no)" />
    </div>
    <div>
        <x-input-label for="location" value="Location" />
        <x-text-input id="location" name="location" class="mt-1 block w-full" :value="old('location', $asset->location)" />
    </div>
    <div>
        <x-input-label for="purchase_date" value="Purchase date" />
        <x-text-input id="purchase_date" name="purchase_date" type="date" class="mt-1 block w-full" :value="old('purchase_date', optional($asset->purchase_date)->format('Y-m-d'))" />
    </div>
    <div>
        <x-input-label for="purchase_cost" value="Purchase cost" />
        <x-text-input id="purchase_cost" name="purchase_cost" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('purchase_cost', $asset->purchase_cost)" />
    </div>
    <div>
        <x-input-label for="warranty_until" value="Warranty until" />
        <x-text-input id="warranty_until" name="warranty_until" type="date" class="mt-1 block w-full" :value="old('warranty_until', optional($asset->warranty_until)->format('Y-m-d'))" />
    </div>
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Asset\Models\Asset::STATUSES as $s)
                <option value="{{ $s }}" @selected(old('status', $asset->status) === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Notes" />
        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('notes', $asset->notes) }}</textarea>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('assets.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
