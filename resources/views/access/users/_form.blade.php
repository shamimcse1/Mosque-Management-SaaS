@csrf
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <label class="mb-1.5 block text-sm font-medium text-gray-700">Name</label>
        <input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <label class="mb-1.5 block text-sm font-medium text-gray-700">Email</label>
        <input name="email" type="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>
    @unless ($user->exists)
        <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">Temporary password</label>
            <input name="password" type="password" required class="w-full rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
    @endunless
    <div>
        <label class="mb-1.5 block text-sm font-medium text-gray-700">Role</label>
        <select name="role" required class="w-full rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            @foreach ($roles as $r)
                <option value="{{ $r }}" @selected(old('role', $current) === $r)>{{ $r }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('role')" class="mt-2" />
    </div>
</div>
<div class="mt-6 flex items-center gap-3">
    <x-primary-button>Save</x-primary-button>
    <a href="{{ route('access.users.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">Cancel</a>
</div>
