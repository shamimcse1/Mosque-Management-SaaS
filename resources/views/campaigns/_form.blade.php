@csrf

<div class="space-y-5">
    <div>
        <x-input-label for="title" value="Campaign title" />
        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $campaign->title)" required autofocus />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" value="Description" />
        <textarea id="description" name="description" rows="3" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('description', $campaign->description) }}</textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <x-input-label for="goal_amount" value="Goal amount" />
            <x-text-input id="goal_amount" name="goal_amount" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('goal_amount', $campaign->goal_amount)" required />
            <x-input-error :messages="$errors->get('goal_amount')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="donation_category_id" value="Linked donation category" />
            <select id="donation_category_id" name="donation_category_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
                <option value="">— None (manual) —</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('donation_category_id', $campaign->donation_category_id) == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-400">Raised is summed from donations in this category.</p>
        </div>
        <div>
            <x-input-label for="sort_order" value="Sort order" />
            <x-text-input id="sort_order" name="sort_order" type="number" class="mt-1 block w-full" :value="old('sort_order', $campaign->sort_order)" />
        </div>
        <div class="flex items-end">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $campaign->is_active ?? true)) class="rounded border-gray-300 text-emerald-600">
                Active (shown on the public site)
            </label>
        </div>
    </div>
</div>

<div class="mt-6 flex items-center gap-4">
    <x-primary-button>Save campaign</x-primary-button>
    <a href="{{ route('campaigns.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
