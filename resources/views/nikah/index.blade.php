<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Nikah Records') }}</h2>
            @can('nikah.manage')
                <a href="{{ route('nikah.create') }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">+ New Nikah</a>
            @endcan
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr><th class="px-6 py-3">Certificate #</th><th class="px-6 py-3">Groom</th><th class="px-6 py-3">Bride</th><th class="px-6 py-3">Date</th><th class="px-6 py-3">Witnesses</th>@can('nikah.manage')<th class="px-6 py-3"></th>@endcan</tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($records as $record)
                            <tr class="hover:bg-gray-50 cursor-pointer" onclick="window.location='{{ route('nikah.show', $record) }}'">
                                <td class="px-6 py-3 font-mono text-xs text-gray-700">{{ $record->certificate_no ?: '—' }}</td>
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $record->groom_name }}</td>
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $record->bride_name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $record->nikah_date->format('d M Y') }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $record->witnesses_count }}</td>
                                @can('nikah.manage')
                                    <td class="px-6 py-3 text-right space-x-3 whitespace-nowrap" onclick="event.stopPropagation()">
                                        <a href="{{ route('nikah.certificate', $record) }}" class="text-gray-600 hover:underline">Certificate</a>
                                        <a href="{{ route('nikah.edit', $record) }}" class="text-emerald-700 hover:underline">Edit</a>
                                        <form action="{{ route('nikah.destroy', $record) }}" method="POST" class="inline" onsubmit="return confirm('Remove?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Delete</button></form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-4">
                                <x-empty-state icon="heart" title="No nikah records yet"
                                    description="Register your first marriage to issue certificates and keep records."
                                    :action="route('nikah.create')" action-label="New Nikah"
                                    :can="auth()->user()->can('nikah.manage')" />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                <div class="p-4">{{ $records->links() }}</div>
            </div>
        </div>
</x-app-layout>
