@csrf
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="name" value="Student name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $student->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="guardian_name" value="Guardian name" />
        <x-text-input id="guardian_name" name="guardian_name" class="mt-1 block w-full" :value="old('guardian_name', $student->guardian_name)" />
    </div>
    <div>
        <x-input-label for="phone" value="Phone" />
        <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $student->phone)" />
    </div>
    <div>
        <x-input-label for="date_of_birth" value="Date of birth" />
        <x-text-input id="date_of_birth" name="date_of_birth" type="date" class="mt-1 block w-full" :value="old('date_of_birth', optional($student->date_of_birth)->format('Y-m-d'))" />
    </div>
    <div>
        <x-input-label for="education_class_id" value="Class" />
        <select id="education_class_id" name="education_class_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="">— Unassigned —</option>
            @foreach ($classes as $c)
                <option value="{{ $c->id }}" @selected(old('education_class_id', $student->education_class_id) == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Education\Models\Student::STATUSES as $s)
                <option value="{{ $s }}" @selected(old('status', $student->status) === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('education.students.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
