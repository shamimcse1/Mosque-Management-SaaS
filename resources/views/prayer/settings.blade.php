<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Prayer Settings') }}</h2>
            <a href="{{ route('prayer.index') }}" class="text-sm text-gray-600 hover:underline">← Back to times</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('prayer.settings.update') }}" class="space-y-6">
                    @csrf @method('PUT')
                    @php($offsets = $setting->offsets())

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="latitude" value="Latitude" />
                            <x-text-input id="latitude" name="latitude" type="number" step="0.000001" class="mt-1 block w-full" :value="old('latitude', $setting->latitude)" required />
                            <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="longitude" value="Longitude" />
                            <x-text-input id="longitude" name="longitude" type="number" step="0.000001" class="mt-1 block w-full" :value="old('longitude', $setting->longitude)" required />
                            <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="timezone" value="Timezone" />
                            <x-text-input id="timezone" name="timezone" class="mt-1 block w-full" :value="old('timezone', $setting->timezone)" required />
                            <x-input-error :messages="$errors->get('timezone')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="method" value="Calculation method" />
                            <select id="method" name="method" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
                                @foreach ($methods as $key => $m)
                                    <option value="{{ $key }}" @selected(old('method', $setting->method) === $key)>{{ $m['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="asr_factor" value="Asr method" />
                            <select id="asr_factor" name="asr_factor" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
                                <option value="1" @selected(old('asr_factor', $setting->asr_factor) == 1)>Standard (Shafi/Maliki/Hanbali)</option>
                                <option value="2" @selected(old('asr_factor', $setting->asr_factor) == 2)>Hanafi</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="jummah_time" value="Jummah time" />
                            <x-text-input id="jummah_time" name="jummah_time" type="time" class="mt-1 block w-full" :value="old('jummah_time', $setting->jummah_time ? substr($setting->jummah_time,0,5) : '')" />
                            <x-input-error :messages="$errors->get('jummah_time')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">Iqamah offsets (minutes after Azan)</h3>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                            @foreach (['fajr','dhuhr','asr','maghrib','isha'] as $name)
                                <div>
                                    <label class="block text-xs text-gray-500 capitalize">{{ $name }}</label>
                                    <input type="number" min="0" max="120" name="offsets[{{ $name }}]"
                                           value="{{ old('offsets.'.$name, $offsets[$name] ?? 0) }}"
                                           class="mt-1 w-full border-gray-300 rounded-lg shadow-sm text-sm" />
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <x-primary-button>Save settings</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
