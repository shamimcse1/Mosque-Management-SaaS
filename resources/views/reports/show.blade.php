<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-gray-900">{{ $title }}</h1>
            <a href="{{ route('reports.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">← All reports</a>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8">
        <div class="mx-auto max-w-5xl space-y-4">
            <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4">
                @if ($from)
                    <form method="GET" class="flex items-end gap-3">
                        <div>
                            <label class="block text-xs text-gray-500">From</label>
                            <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="mt-1 rounded-lg border-gray-200 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">To</label>
                            <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="mt-1 rounded-lg border-gray-200 text-sm" />
                        </div>
                        <button class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">Apply</button>
                    </form>
                @endif
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
                   class="ms-auto inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    Export CSV
                </a>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400">
                                @foreach ($columns as $col)<th class="px-6 py-3 {{ $loop->last ? 'text-right' : '' }}">{{ $col }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($rows as $row)
                                <tr class="hover:bg-gray-50/60">
                                    @foreach ($row as $cell)<td class="px-6 py-3 {{ $loop->last ? 'text-right font-medium text-gray-900' : 'text-gray-600' }}">{{ $cell ?: '—' }}</td>@endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($columns) }}" class="px-6 py-4">
                                    <x-empty-state icon="document" title="No data for this period"
                                        description="Try adjusting the date range or filters to see results." compact />
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 px-6 py-3 text-xs text-gray-400">{{ count($rows) }} rows</div>
            </div>
        </div>
    </div>
</x-app-layout>
