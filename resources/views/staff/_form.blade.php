@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="name" value="Full name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $staff->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="designation" value="Designation" />
        <x-text-input id="designation" name="designation" class="mt-1 block w-full" :value="old('designation', $staff->designation)" placeholder="Imam, Muezzin…" />
        <x-input-error :messages="$errors->get('designation')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="phone" value="Phone" />
        <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $staff->phone)" />
    </div>
    <div>
        <x-input-label for="email" value="Email" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $staff->email)" />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="monthly_salary" value="Monthly salary" />
        <x-text-input id="monthly_salary" name="monthly_salary" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('monthly_salary', $staff->monthly_salary)" />
        <x-input-error :messages="$errors->get('monthly_salary')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="joined_at" value="Joined on" />
        <x-text-input id="joined_at" name="joined_at" type="date" class="mt-1 block w-full" :value="old('joined_at', optional($staff->joined_at)->format('Y-m-d'))" />
    </div>
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Staff\Models\Staff::statuses() as $s)
                <option value="{{ $s }}" @selected(old('status', $staff->status) === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="performance_note" value="Performance notes" />
        <textarea id="performance_note" name="performance_note" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('performance_note', $staff->performance_note) }}</textarea>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('staff.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
