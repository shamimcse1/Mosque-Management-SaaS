<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ $event->title }}</h2>
            <div class="flex items-center gap-3">
                @can('events.manage')
                    <a href="{{ route('events.edit', $event) }}" class="text-sm text-emerald-700 hover:underline">Edit</a>
                @endcan
                <a href="{{ route('events.index') }}" class="text-sm text-gray-600 hover:underline">← Back</a>
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            {{-- Details --}}
            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div><dt class="text-gray-500">Type</dt><dd class="font-medium capitalize">{{ $event->type }}</dd></div>
                <div><dt class="text-gray-500">When</dt><dd class="font-medium">{{ $event->starts_at->format('d M Y, g:i A') }}</dd></div>
                <div><dt class="text-gray-500">Location</dt><dd class="font-medium">{{ $event->location ?: '—' }}</dd></div>
                <div>
                    <dt class="text-gray-500">Seats</dt>
                    <dd class="font-medium">
                        {{ $event->registrations->count() }}{{ $event->capacity ? ' / '.$event->capacity : '' }}
                        @if ($event->capacity && $event->isFull())<span class="text-red-600 text-xs">(full)</span>@endif
                    </dd>
                </div>
                @if ($event->description)
                    <div class="col-span-full"><dt class="text-gray-500">Description</dt><dd class="mt-1">{{ $event->description }}</dd></div>
                @endif
            </div>

            {{-- Register form --}}
            @can('events.manage')
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800 mb-3 text-sm">Register attendee</h3>
                    @if ($event->isFull())
                        <p class="text-sm text-red-600">This event has reached capacity.</p>
                    @else
                        <form action="{{ route('events.registrations.store', $event) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                            @csrf
                            <div>
                                <label class="block text-xs text-gray-500">Member</label>
                                <select name="member_id" class="mt-1 w-full border-gray-300 rounded-lg text-sm">
                                    <option value="">— Guest —</option>
                                    @foreach ($members as $m)
                                        <option value="{{ $m->id }}">{{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">or Guest name</label>
                                <input name="name" value="{{ old('name') }}" class="mt-1 w-full border-gray-300 rounded-lg text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Phone</label>
                                <input name="phone" value="{{ old('phone') }}" class="mt-1 w-full border-gray-300 rounded-lg text-sm" />
                            </div>
                            <div><x-primary-button>Register</x-primary-button></div>
                            @error('name') <p class="col-span-4 text-xs text-red-600">{{ $message }}</p> @enderror
                        </form>
                    @endif
                </div>
            @endcan

            {{-- Registrations --}}
            <div class="bg-white shadow-sm rounded-lg p-5">
                <h3 class="font-semibold text-gray-800 mb-3 text-sm">Registrations ({{ $event->registrations->count() }})</h3>
                <table class="w-full text-sm">
                    <thead class="text-xs uppercase text-gray-500 text-left">
                        <tr><th class="py-2">Name</th><th class="py-2">Phone</th><th class="py-2">Attended</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($event->registrations as $reg)
                            <tr>
                                <td class="py-2 font-medium text-gray-900">{{ $reg->name }} @if($reg->member_id)<span class="text-xs text-gray-400">(member)</span>@endif</td>
                                <td class="py-2 text-gray-600">{{ $reg->phone ?: '—' }}</td>
                                <td class="py-2">
                                    @can('events.manage')
                                        <form action="{{ route('events.registrations.attendance', [$event, $reg]) }}" method="POST">
                                            @csrf
                                            <button class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $reg->attended ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-500' }}">
                                                {{ $reg->attended ? '✓ Present' : 'Mark present' }}
                                            </button>
                                        </form>
                                    @else
                                        {{ $reg->attended ? '✓' : '—' }}
                                    @endcan
                                </td>
                                <td class="py-2 text-right">
                                    @can('events.manage')
                                        <form action="{{ route('events.registrations.destroy', [$event, $reg]) }}" method="POST" onsubmit="return confirm('Remove?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline text-xs">✕</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-2"><x-empty-state icon="members" title="No registrations yet" size="sm" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
</x-app-layout>
