<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Activity Log') }}</h1>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8">
        <div class="space-y-6">
            <form method="GET" class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-4">
                <select name="action" class="rounded-lg border-gray-200 text-sm" onchange="this.form.submit()">
                    <option value="">All actions</option>
                    @foreach (['created', 'updated', 'deleted'] as $a)
                        <option value="{{ $a }}" @selected(request('action') === $a)>{{ ucfirst($a) }}</option>
                    @endforeach
                </select>
                <select name="type" class="rounded-lg border-gray-200 text-sm" onchange="this.form.submit()">
                    <option value="">All types</option>
                    @foreach ($types as $t)
                        <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </form>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400">
                            <th class="px-6 py-3">When</th>
                            <th class="px-6 py-3">User</th>
                            <th class="px-6 py-3">Action</th>
                            <th class="px-6 py-3">Record</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($logs as $log)
                            @php($c = ['created' => 'bg-emerald-50 text-emerald-700', 'updated' => 'bg-amber-50 text-amber-700', 'deleted' => 'bg-rose-50 text-rose-700'][$log->action] ?? 'bg-gray-100 text-gray-600')
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-6 py-3 text-gray-500" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</td>
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $log->user_name ?? 'System' }}</td>
                                <td class="px-6 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $c }}">{{ ucfirst($log->action) }}</span></td>
                                <td class="px-6 py-3 text-gray-700">
                                    <span class="text-gray-400">{{ $log->subject_type }}</span>
                                    {{ $log->subject_label }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-4">
                                @if (request()->filled('action') || request()->filled('type'))
                                    <x-empty-state icon="inbox" title="No activity matches your filters"
                                        description="Try a different action or type, or clear the filters."
                                        :action="route('activity.index')" action-label="Clear filters" action-icon="reset" />
                                @else
                                    <x-empty-state icon="clipboard" title="No activity recorded yet"
                                        description="Actions taken across your workspace will appear here as an audit trail." />
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-100 p-4">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
