@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div class="sm:col-span-2">
        <x-input-label for="title" value="Title" />
        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $event->title)" required autofocus />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="type" value="Type" />
        <select id="type" name="type" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Event\Models\Event::TYPES as $t)
                <option value="{{ $t }}" @selected(old('type', $event->type) === $t)>{{ ucfirst($t) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Event\Models\Event::STATUSES as $s)
                <option value="{{ $s }}" @selected(old('status', $event->status) === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="starts_at" value="Starts at" />
        <x-text-input id="starts_at" name="starts_at" type="datetime-local" class="mt-1 block w-full"
                      :value="old('starts_at', optional($event->starts_at)->format('Y-m-d\TH:i'))" required />
        <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="ends_at" value="Ends at (optional)" />
        <x-text-input id="ends_at" name="ends_at" type="datetime-local" class="mt-1 block w-full"
                      :value="old('ends_at', optional($event->ends_at)->format('Y-m-d\TH:i'))" />
        <x-input-error :messages="$errors->get('ends_at')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="location" value="Location" />
        <x-text-input id="location" name="location" class="mt-1 block w-full" :value="old('location', $event->location)" />
    </div>
    <div>
        <x-input-label for="capacity" value="Capacity (blank = unlimited)" />
        <x-text-input id="capacity" name="capacity" type="number" min="1" class="mt-1 block w-full" :value="old('capacity', $event->capacity)" />
        <x-input-error :messages="$errors->get('capacity')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="description" value="Description" />
        <textarea id="description" name="description" rows="3" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('description', $event->description) }}</textarea>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('events.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
