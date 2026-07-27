<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Events') }}</h2>
            @can('events.manage')
                <a href="{{ route('events.create') }}"
                   class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">
                    + New Event
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <form method="GET" class="p-4 border-b">
                    <select name="type" class="border-gray-300 rounded-lg shadow-sm text-sm" onchange="this.form.submit()">
                        <option value="">All types</option>
                        @foreach (\App\Modules\Event\Models\Event::TYPES as $t)
                            <option value="{{ $t }}" @selected(request('type') === $t)>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </form>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Event</th><th class="px-6 py-3">Type</th>
                            <th class="px-6 py-3">When</th><th class="px-6 py-3">Registered</th><th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($events as $event)
                            <tr class="hover:bg-gray-50 cursor-pointer" onclick="window.location='{{ route('events.show', $event) }}'">
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $event->title }}</td>
                                <td class="px-6 py-3 text-gray-600 capitalize">{{ $event->type }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $event->starts_at->format('d M Y, g:i A') }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $event->registrations_count }}{{ $event->capacity ? '/'.$event->capacity : '' }}</td>
                                <td class="px-6 py-3">
                                    @php($c = ['published'=>'bg-emerald-100 text-emerald-800','draft'=>'bg-gray-100 text-gray-600','cancelled'=>'bg-red-100 text-red-800'][$event->status])
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $c }}">{{ ucfirst($event->status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-4">
                                @if (request()->filled('type'))
                                    <x-empty-state icon="inbox" title="No events match this filter"
                                        description="Try a different type, or clear the filter."
                                        :action="route('events.index')" action-label="Clear filter" action-icon="reset" />
                                @else
                                    <x-empty-state icon="calendar" title="No events yet"
                                        description="Schedule your first event to keep the community informed."
                                        :action="route('events.create')" action-label="Add Event"
                                        :can="auth()->user()->can('events.manage')" />
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                <div class="p-4">{{ $events->links() }}</div>
            </div>
        </div>
</x-app-layout>
