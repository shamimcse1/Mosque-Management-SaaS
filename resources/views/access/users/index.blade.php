<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-gray-900">{{ __('Users') }}</h1>
            <a href="{{ route('access.users.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-emerald-700">+ Add User</a>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8">
        <div class="space-y-6">
            @if (session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400"><th class="px-6 py-3">Name</th><th class="px-6 py-3">Email</th><th class="px-6 py-3">Role</th><th class="px-6 py-3"></th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($users as $user)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-6 py-3.5 font-medium text-gray-900">{{ $user->name }}</td>
                                <td class="px-6 py-3.5 text-gray-600">{{ $user->email }}</td>
                                <td class="px-6 py-3.5"><span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">{{ $user->getRoleNames()->first() ?? '—' }}</span></td>
                                <td class="px-6 py-3.5 text-right space-x-3">
                                    <a href="{{ route('access.users.edit', $user) }}" class="text-emerald-700 hover:underline">Edit</a>
                                    @if ($user->id !== auth()->id())
                                        <form action="{{ route('access.users.destroy', $user) }}" method="POST" class="inline" onsubmit="return confirm('Remove this user?')">@csrf @method('DELETE')<button class="text-rose-600 hover:underline">Remove</button></form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-4">
                                <x-empty-state icon="members" title="No users yet"
                                    description="Invite team members and assign them roles to collaborate."
                                    :action="route('access.users.create')" action-label="Add User" />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-100 p-4">{{ $users->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
