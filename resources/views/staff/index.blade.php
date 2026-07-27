<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Staff') }}</h2>
            @can('staff.manage')
                <a href="{{ route('staff.create') }}"
                   class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">
                    + Add Staff
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-4 flex items-center justify-between">
                <div class="text-sm text-gray-600">
                    Using <span class="font-semibold text-gray-900">{{ $used }}</span>
                    of {{ $limit < 0 ? '∞' : $limit }} staff on your plan.
                </div>
                @if ($limit >= 0)
                    <div class="w-40 bg-gray-200 rounded-full h-2">
                        <div class="bg-emerald-600 h-2 rounded-full" style="width: {{ min(100, $limit ? ($used / $limit) * 100 : 0) }}%"></div>
                    </div>
                @endif
            </div>

            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <form method="GET" class="p-4 border-b">
                    <input name="q" value="{{ request('q') }}" placeholder="Search name or designation…"
                           class="w-full sm:w-80 border-gray-300 rounded-lg shadow-sm text-sm" />
                </form>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Name</th><th class="px-6 py-3">Designation</th>
                            <th class="px-6 py-3">Phone</th><th class="px-6 py-3 text-right">Salary</th>
                            <th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($staff as $member)
                            <tr class="hover:bg-gray-50 cursor-pointer" onclick="window.location='{{ route('staff.show', $member) }}'">
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $member->name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $member->designation ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $member->phone ?: '—' }}</td>
                                <td class="px-6 py-3 text-right text-gray-900">@money($member->monthly_salary)</td>
                                <td class="px-6 py-3">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $member->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                        {{ ucfirst($member->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-4">
                                @if (request()->filled('q'))
                                    <x-empty-state icon="inbox" title="No staff match your search"
                                        description="No results for “{{ request('q') }}”. Try a different name or designation."
                                        :action="route('staff.index')" action-label="Clear search" action-icon="reset" />
                                @else
                                    <x-empty-state icon="staff" title="No staff yet"
                                        description="Add imams, teachers, and other staff to manage roles and attendance."
                                        :action="route('staff.create')" action-label="Add Staff"
                                        :can="auth()->user()->can('staff.manage')" />
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                <div class="p-4">{{ $staff->links() }}</div>
            </div>
        </div>
</x-app-layout>
