<x-platform-layout title="Mosques">
    <x-slot:actions>
        <a href="{{ route('platform.tenants.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            New Mosque
        </a>
    </x-slot:actions>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
            <div class="relative flex-1 min-w-[200px]">
                <svg class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                <input name="q" value="{{ request('q') }}" placeholder="Search name or subdomain…"
                       class="w-full rounded-lg border-slate-200 pl-9 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
            </div>
            <select name="status" class="rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                <option value="">All statuses</option>
                @foreach (['trial', 'active', 'suspended'] as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-400">
                        <th class="px-6 py-3">Mosque</th>
                        <th class="px-6 py-3">Subdomain</th>
                        <th class="px-6 py-3">Plan</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tenants as $tenant)
                        @php($badge = ['active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'trial' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'suspended' => 'bg-rose-50 text-rose-700 ring-rose-600/20'][$tenant->status] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20')
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-3.5">
                                <a href="{{ route('platform.tenants.show', $tenant) }}" class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 text-sm font-semibold text-slate-600">{{ strtoupper(substr($tenant->name, 0, 1)) }}</span>
                                    <span class="font-medium text-slate-900">{{ $tenant->name }}</span>
                                </a>
                            </td>
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-500">{{ $tenant->slug }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $tenant->subscription?->plan?->name ?? '—' }}</td>
                            <td class="px-6 py-3.5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ring-1 ring-inset {{ $badge }}">{{ $tenant->status }}</span>
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <div class="inline-flex items-center gap-3">
                                    @if ($tenant->status === 'suspended')
                                        <form action="{{ route('platform.tenants.activate', $tenant) }}" method="POST">@csrf<button class="text-sm font-medium text-emerald-600 hover:text-emerald-700">Activate</button></form>
                                    @else
                                        <form action="{{ route('platform.tenants.suspend', $tenant) }}" method="POST">@csrf<button class="text-sm font-medium text-amber-600 hover:text-amber-700">Suspend</button></form>
                                    @endif
                                    <form action="{{ route('platform.tenants.destroy', $tenant) }}" method="POST" onsubmit="return confirm('Delete this mosque? (soft delete)')">@csrf @method('DELETE')<button class="text-sm font-medium text-rose-600 hover:text-rose-700">Delete</button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-4">
                            @if (request()->filled('q') || request()->filled('status'))
                                <x-empty-state icon="inbox" title="No mosques match your filters"
                                    description="Try a different name, subdomain, or status, or clear the filters."
                                    :action="route('platform.tenants.index')" action-label="Clear filters" action-icon="reset" />
                            @else
                                <x-empty-state icon="building" title="No mosques yet"
                                    description="Onboard your first tenant to start managing mosques on the platform."
                                    :action="route('platform.tenants.create')" action-label="Add Mosque" />
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 p-4">{{ $tenants->links() }}</div>
    </div>
</x-platform-layout>
