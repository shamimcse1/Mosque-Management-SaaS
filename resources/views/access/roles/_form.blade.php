@csrf
@php($grouped = collect($permissions)->groupBy(fn ($p) => explode('.', $p)[0]))
<div class="space-y-6">
    <div>
        <label class="mb-1.5 block text-sm font-medium text-gray-700">Role name</label>
        <input name="name" value="{{ old('name', $role->name) }}" required autofocus
               class="w-full max-w-sm rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <div class="mb-2 text-sm font-medium text-gray-700">Permissions</div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($grouped as $group => $perms)
                <div class="rounded-xl border border-gray-200 p-4">
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">{{ $group }}</div>
                    <div class="space-y-1.5">
                        @foreach ($perms as $perm)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="permissions[]" value="{{ $perm }}"
                                       @checked(in_array($perm, old('permissions', $granted)))
                                       class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" />
                                {{ explode('.', $perm)[1] ?? $perm }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex items-center gap-3">
        <x-primary-button>Save role</x-primary-button>
        <a href="{{ route('access.roles.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">Cancel</a>
    </div>
</div>
