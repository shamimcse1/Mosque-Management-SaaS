@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div class="sm:col-span-2">
        <x-input-label for="deceased_name" value="Deceased name" />
        <x-text-input id="deceased_name" name="deceased_name" class="mt-1 block w-full" :value="old('deceased_name', $record->deceased_name)" required autofocus />
        <x-input-error :messages="$errors->get('deceased_name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="gender" value="Gender" />
        <select id="gender" name="gender" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="">—</option>
            @foreach (\App\Modules\Janazah\Models\JanazahRecord::GENDERS as $g)
                <option value="{{ $g }}" @selected(old('gender', $record->gender) === $g)>{{ ucfirst($g) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="age" value="Age" />
        <x-text-input id="age" name="age" type="number" min="0" max="150" class="mt-1 block w-full" :value="old('age', $record->age)" />
        <x-input-error :messages="$errors->get('age')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="date_of_death" value="Date of death" />
        <x-text-input id="date_of_death" name="date_of_death" type="date" class="mt-1 block w-full" :value="old('date_of_death', optional($record->date_of_death)->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('date_of_death')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="janazah_at" value="Janazah prayer time" />
        <x-text-input id="janazah_at" name="janazah_at" type="datetime-local" class="mt-1 block w-full" :value="old('janazah_at', optional($record->janazah_at)->format('Y-m-d\TH:i'))" />
    </div>
    <div>
        <x-input-label for="burial_location" value="Burial location" />
        <x-text-input id="burial_location" name="burial_location" class="mt-1 block w-full" :value="old('burial_location', $record->burial_location)" />
    </div>
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Janazah\Models\JanazahRecord::STATUSES as $s)
                <option value="{{ $s }}" @selected(old('status', $record->status) === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="next_of_kin" value="Next of kin" />
        <x-text-input id="next_of_kin" name="next_of_kin" class="mt-1 block w-full" :value="old('next_of_kin', $record->next_of_kin)" />
    </div>
    <div>
        <x-input-label for="contact_phone" value="Contact phone" />
        <x-text-input id="contact_phone" name="contact_phone" class="mt-1 block w-full" :value="old('contact_phone', $record->contact_phone)" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Notes" />
        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('notes', $record->notes) }}</textarea>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('janazah.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
