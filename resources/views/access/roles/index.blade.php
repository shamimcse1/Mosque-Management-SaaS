<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-gray-900">{{ __('Roles') }}</h1>
            <a href="{{ route('access.roles.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-emerald-700">+ New Role</a>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8">
        <div class="space-y-6">
            @if (session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400"><th class="px-6 py-3">Role</th><th class="px-6 py-3">Permissions</th><th class="px-6 py-3">Users</th><th class="px-6 py-3"></th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($roles as $role)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-6 py-3.5 font-medium text-gray-900">{{ $role->name }}</td>
                                <td class="px-6 py-3.5 text-gray-500">{{ $role->permissions_count }}</td>
                                <td class="px-6 py-3.5 text-gray-500">{{ $role->users_count }}</td>
                                <td class="px-6 py-3.5 text-right space-x-3">
                                    <a href="{{ route('access.roles.edit', $role) }}" class="text-emerald-700 hover:underline">Edit</a>
                                    <form action="{{ route('access.roles.destroy', $role) }}" method="POST" class="inline" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')<button class="text-rose-600 hover:underline">Delete</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-4">
                                <x-empty-state icon="shield" title="No roles yet"
                                    description="Create custom roles to control what each team member can access."
                                    :action="route('access.roles.create')" action-label="New Role" />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
