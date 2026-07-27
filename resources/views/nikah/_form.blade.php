@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="groom_name" value="Groom name" />
        <x-text-input id="groom_name" name="groom_name" class="mt-1 block w-full" :value="old('groom_name', $record->groom_name)" required autofocus />
        <x-input-error :messages="$errors->get('groom_name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="bride_name" value="Bride name" />
        <x-text-input id="bride_name" name="bride_name" class="mt-1 block w-full" :value="old('bride_name', $record->bride_name)" required />
        <x-input-error :messages="$errors->get('bride_name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="groom_father" value="Groom's father" />
        <x-text-input id="groom_father" name="groom_father" class="mt-1 block w-full" :value="old('groom_father', $record->groom_father)" />
    </div>
    <div>
        <x-input-label for="bride_father" value="Bride's father" />
        <x-text-input id="bride_father" name="bride_father" class="mt-1 block w-full" :value="old('bride_father', $record->bride_father)" />
    </div>
    <div>
        <x-input-label for="mahr" value="Mahr (dower)" />
        <x-text-input id="mahr" name="mahr" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('mahr', $record->mahr)" />
    </div>
    <div>
        <x-input-label for="registrar" value="Officiant (Imam)" />
        <x-text-input id="registrar" name="registrar" class="mt-1 block w-full" :value="old('registrar', $record->registrar)" />
    </div>
    <div>
        <x-input-label for="nikah_date" value="Date" />
        <x-text-input id="nikah_date" name="nikah_date" type="date" class="mt-1 block w-full" :value="old('nikah_date', optional($record->nikah_date)->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('nikah_date')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="location" value="Location" />
        <x-text-input id="location" name="location" class="mt-1 block w-full" :value="old('location', $record->location)" />
    </div>
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="booked" @selected(old('status', $record->status)==='booked')>Booked</option>
            <option value="registered" @selected(old('status', $record->status)==='registered')>Registered</option>
        </select>
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Notes" />
        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('notes', $record->notes) }}</textarea>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('nikah.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
