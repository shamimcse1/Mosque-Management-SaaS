@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="name" value="Class name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $class->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="teacher_id" value="Teacher" />
        <select id="teacher_id" name="teacher_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="">— Unassigned —</option>
            @foreach ($teachers as $t)
                <option value="{{ $t->id }}" @selected(old('teacher_id', $class->teacher_id) == $t->id)>{{ $t->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="schedule" value="Schedule" />
        <x-text-input id="schedule" name="schedule" class="mt-1 block w-full" :value="old('schedule', $class->schedule)" placeholder="Sat–Wed 5–7pm" />
    </div>
    <div>
        <x-input-label for="monthly_fee" value="Monthly fee" />
        <x-text-input id="monthly_fee" name="monthly_fee" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('monthly_fee', $class->monthly_fee)" />
    </div>
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="active" @selected(old('status', $class->status)==='active')>Active</option>
            <option value="inactive" @selected(old('status', $class->status)==='inactive')>Inactive</option>
        </select>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('education.classes.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
