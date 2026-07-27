<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Prayer Times') }}</h2>
            @can('prayer.manage')
                <a href="{{ route('prayer.settings') }}" class="text-sm text-emerald-700 hover:underline">Settings ⚙</a>
            @endcan
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            {{-- Date header with Hijri + navigation --}}
            <div class="bg-white shadow-sm rounded-lg p-5 flex items-center justify-between">
                @php($d = $date->toDateString())
                <a href="{{ route('prayer.index', ['date' => $date->copy()->subDay()->toDateString()]) }}"
                   class="px-3 py-1 rounded-md text-gray-500 hover:bg-gray-100">←</a>
                <div class="text-center">
                    <div class="text-lg font-semibold text-gray-900">{{ $schedule['date']->format('l, d M Y') }}</div>
                    <div class="text-sm text-emerald-700">{{ $schedule['hijri'] }}</div>
                </div>
                <a href="{{ route('prayer.index', ['date' => $date->copy()->addDay()->toDateString()]) }}"
                   class="px-3 py-1 rounded-md text-gray-500 hover:bg-gray-100">→</a>
            </div>

            {{-- Prayer board --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Prayer</th>
                            <th class="px-6 py-3">Azan</th>
                            <th class="px-6 py-3">Iqamah</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($schedule['prayers'] as $name => $p)
                            <tr>
                                <td class="px-6 py-3 font-medium text-gray-900 capitalize">{{ $name }}</td>
                                <td class="px-6 py-3 text-gray-900">{{ $p['azan']->format('g:i A') }}</td>
                                <td class="px-6 py-3 text-gray-700">{{ $p['iqamah']->format('g:i A') }}</td>
                                <td class="px-6 py-3">
                                    @if ($p['source'] === 'manual')
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-amber-100 text-amber-800">manual</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-50 text-gray-500">
                            <td class="px-6 py-2">Sunrise</td>
                            <td class="px-6 py-2" colspan="3">{{ $schedule['sunrise']->format('g:i A') }}</td>
                        </tr>
                        @if ($schedule['jummah'])
                            <tr class="bg-gray-50 text-gray-700">
                                <td class="px-6 py-2 font-medium">Jummah</td>
                                <td class="px-6 py-2" colspan="3">{{ $schedule['jummah']->format('g:i A') }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- Manual override --}}
            @can('prayer.manage')
                <div x-data="{ open: {{ $override ? 'true' : 'false' }} }" class="bg-white shadow-sm rounded-lg p-5">
                    <button @click="open = !open" class="text-sm font-medium text-gray-700">
                        ✎ Override times for this day
                    </button>
                    <div x-show="open" x-cloak class="mt-4">
                        <form method="POST" action="{{ route('prayer.override.store') }}">
                            @csrf
                            <input type="hidden" name="date" value="{{ $d }}">
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                                @foreach (\App\Modules\Prayer\Models\PrayerTimeOverride::PRAYERS as $name)
                                    <div>
                                        <label class="block text-xs text-gray-500 capitalize">{{ $name }}</label>
                                        <input type="time" name="{{ $name }}"
                                               value="{{ $override?->{$name} ? substr($override->{$name}, 0, 5) : '' }}"
                                               class="mt-1 w-full border-gray-300 rounded-lg shadow-sm text-sm" />
                                    </div>
                                @endforeach
                            </div>
                            <p class="text-xs text-gray-400 mt-2">Leave blank to use the calculated time.</p>
                            <div class="flex items-center gap-3 mt-3">
                                <x-primary-button>Save overrides</x-primary-button>
                                @if ($override)
                                    <button form="revert-{{ $d }}" class="text-sm text-red-600 hover:underline">Revert to calculated</button>
                                @endif
                            </div>
                        </form>
                        @if ($override)
                            <form id="revert-{{ $d }}" method="POST" action="{{ route('prayer.override.destroy') }}">
                                @csrf @method('DELETE')
                                <input type="hidden" name="date" value="{{ $d }}">
                            </form>
                        @endif
                    </div>
                </div>
            @endcan
        </div>
</x-app-layout>
