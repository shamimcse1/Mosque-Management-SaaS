<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Members') }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('members.families.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">Families</a>
            @can('members.manage')
                <a href="{{ route('members.import.form') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">Import</a>
                <a href="{{ route('members.create') }}"
                   class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">
                    + Add Member
                </a>
            @endcan
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">

            {{-- Quota indicator, driven by the entitlements engine --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-4 flex items-center justify-between">
                <div class="text-sm text-gray-600">
                    Using <span class="font-semibold text-gray-900">{{ $used }}</span>
                    of {{ $limit < 0 ? '∞' : $limit }} members on your plan.
                </div>
                @if ($limit >= 0)
                    <div class="w-40 bg-gray-200 rounded-full h-2">
                        <div class="bg-emerald-600 h-2 rounded-full"
                             style="width: {{ min(100, $limit ? ($used / $limit) * 100 : 0) }}%"></div>
                    </div>
                @endif
            </div>

            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <form method="GET" class="p-4 border-b">
                    <input name="q" value="{{ request('q') }}" placeholder="Search name, phone, or ID…"
                           class="w-full sm:w-80 border-gray-300 rounded-lg shadow-sm text-sm" />
                </form>

                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Phone</th>
                            <th class="px-6 py-3">Member #</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($members as $member)
                            <tr>
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $member->name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $member->phone ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $member->membership_no ?: '—' }}</td>
                                <td class="px-6 py-3">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs
                                        {{ $member->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                        {{ ucfirst($member->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right space-x-3">
                                    <a href="{{ route('members.id-card', $member) }}" target="_blank" class="text-gray-500 hover:underline">ID</a>
                                    @can('members.manage')
                                        <a href="{{ route('members.edit', $member) }}" class="text-emerald-700 hover:underline">Edit</a>
                                        <form action="{{ route('members.destroy', $member) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Remove this member?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Delete</button>
                                        </form>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-4">
                                @if (request()->filled('q'))
                                    <x-empty-state icon="inbox" title="No members match your search"
                                        description="No results for “{{ request('q') }}”. Try a different name, phone, or member ID."
                                        :action="route('members.index')" action-label="Clear search" action-icon="reset" />
                                @else
                                    <x-empty-state icon="members" title="No members yet"
                                        description="Add your first community member to start tracking your congregation."
                                        :action="route('members.create')" action-label="Add Member"
                                        :can="auth()->user()->can('members.manage')" />
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table></div>

                <div class="p-4">{{ $members->links() }}</div>
            </div>
        </div>
</x-app-layout>
