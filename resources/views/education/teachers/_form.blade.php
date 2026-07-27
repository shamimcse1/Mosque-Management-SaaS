@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="name" value="Name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $teacher->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="specialization" value="Specialization" />
        <x-text-input id="specialization" name="specialization" class="mt-1 block w-full" :value="old('specialization', $teacher->specialization)" placeholder="Qur'an, Fiqh…" />
    </div>
    <div>
        <x-input-label for="phone" value="Phone" />
        <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $teacher->phone)" />
    </div>
    <div>
        <x-input-label for="email" value="Email" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $teacher->email)" />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="active" @selected(old('status', $teacher->status)==='active')>Active</option>
            <option value="inactive" @selected(old('status', $teacher->status)==='inactive')>Inactive</option>
        </select>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('education.teachers.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
