<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Janazah Records') }}</h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('janazah.guide') }}" class="inline-flex items-center gap-1 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 whitespace-nowrap">Janazah Guide</a>
                @can('janazah.manage')
                    <a href="{{ route('janazah.create') }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">+ New Record</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr><th class="px-6 py-3">Deceased</th><th class="px-6 py-3">Date of death</th><th class="px-6 py-3">Janazah</th><th class="px-6 py-3">Burial</th><th class="px-6 py-3">Status</th>@can('janazah.manage')<th class="px-6 py-3"></th>@endcan</tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($records as $record)
                            <tr>
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $record->deceased_name }}@if($record->age)<span class="text-xs text-gray-400"> · {{ $record->age }}y</span>@endif</td>
                                <td class="px-6 py-3 text-gray-600">{{ $record->date_of_death->format('d M Y') }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ optional($record->janazah_at)->format('d M, g:i A') ?? '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $record->burial_location ?: '—' }}</td>
                                <td class="px-6 py-3">
                                    @php($c = ['pending'=>'bg-amber-100 text-amber-800','scheduled'=>'bg-indigo-100 text-indigo-800','completed'=>'bg-gray-100 text-gray-600'][$record->status])
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $c }}">{{ ucfirst($record->status) }}</span>
                                </td>
                                @can('janazah.manage')
                                    <td class="px-6 py-3 text-right space-x-3">
                                        <a href="{{ route('janazah.edit', $record) }}" class="text-emerald-700 hover:underline">Edit</a>
                                        <form action="{{ route('janazah.destroy', $record) }}" method="POST" class="inline" onsubmit="return confirm('Remove?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Delete</button></form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-4">
                                <x-empty-state icon="moon" title="No janazah records yet"
                                    description="Record a janazah to schedule prayers and track burial arrangements."
                                    :action="route('janazah.create')" action-label="New Record"
                                    :can="auth()->user()->can('janazah.manage')" />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                <div class="p-4">{{ $records->links() }}</div>
            </div>
        </div>
</x-app-layout>
