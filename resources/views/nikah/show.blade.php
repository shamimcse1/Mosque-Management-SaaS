<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ $record->groom_name }} & {{ $record->bride_name }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('nikah.certificate', $record) }}" target="_blank" class="text-sm text-emerald-700 hover:underline">Certificate ↗</a>
                @can('nikah.manage')<a href="{{ route('nikah.edit', $record) }}" class="text-sm text-emerald-700 hover:underline">Edit</a>@endcan
                <a href="{{ route('nikah.index') }}" class="text-sm text-gray-600 hover:underline">← Back</a>
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div><dt class="text-gray-500">Certificate #</dt><dd class="font-mono">{{ $record->certificate_no ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Date</dt><dd class="font-medium">{{ $record->nikah_date->format('d M Y') }}</dd></div>
                <div><dt class="text-gray-500">Mahr</dt><dd class="font-medium">{{ $record->mahr ? money($record->mahr) : '—' }}</dd></div>
                <div><dt class="text-gray-500">Officiant</dt><dd class="font-medium">{{ $record->registrar ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Groom's father</dt><dd class="font-medium">{{ $record->groom_father ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Bride's father</dt><dd class="font-medium">{{ $record->bride_father ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Location</dt><dd class="font-medium">{{ $record->location ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Status</dt><dd class="font-medium capitalize">{{ $record->status }}</dd></div>
            </div>

            {{-- Witnesses --}}
            <div class="bg-white shadow-sm rounded-lg p-5">
                <h3 class="font-semibold text-gray-800 mb-3 text-sm">Witnesses</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    @foreach (['groom' => "Groom's side", 'bride' => "Bride's side"] as $side => $label)
                        <div>
                            <div class="text-xs uppercase text-gray-400 mb-2">{{ $label }}</div>
                            <ul class="divide-y divide-gray-100 text-sm">
                                @forelse ($record->witnesses->where('side', $side) as $w)
                                    <li class="py-2 flex justify-between">
                                        <span><span class="font-medium text-gray-900">{{ $w->name }}</span>@if($w->address)<span class="text-gray-400 text-xs"> — {{ $w->address }}</span>@endif</span>
                                        @can('nikah.manage')
                                            <form action="{{ route('nikah.witnesses.destroy', [$record, $w]) }}" method="POST" onsubmit="return confirm('Remove?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline text-xs">✕</button></form>
                                        @endcan
                                    </li>
                                @empty
                                    <li class="py-2 text-gray-400">None recorded.</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>

                @can('nikah.manage')
                    <form action="{{ route('nikah.witnesses.store', $record) }}" method="POST" class="border-t pt-4 mt-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                        @csrf
                        <input name="name" placeholder="Witness name" required class="border-gray-300 rounded-lg text-sm" />
                        <input name="address" placeholder="Address" class="border-gray-300 rounded-lg text-sm" />
                        <select name="side" class="border-gray-300 rounded-lg text-sm">
                            <option value="groom">Groom's side</option>
                            <option value="bride">Bride's side</option>
                        </select>
                        <x-primary-button>Add witness</x-primary-button>
                    </form>
                @endcan
            </div>
        </div>
</x-app-layout>
