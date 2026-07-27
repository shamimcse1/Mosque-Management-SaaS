<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Settings') }}</h1>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8">
        <div class="mx-auto max-w-2xl">
            @if (session('status'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                <form method="POST" action="{{ route('settings.general.update') }}" class="space-y-6">
                    @csrf @method('PUT')

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Base currency</label>
                            <select name="currency" class="w-full rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach ($currencies as $code)
                                    <option value="{{ $code }}" @selected(old('currency', $tenant->currency) === $code)>{{ $code }} ({{ config("money.symbols.$code") }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Language</label>
                            <select name="locale" class="w-full rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach ($locales as $code => $label)
                                    <option value="{{ $code }}" @selected(old('locale', $tenant->locale) === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Timezone</label>
                            <select name="timezone" class="w-full rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach ($timezones as $tz)
                                    <option value="{{ $tz }}" @selected(old('timezone', $tenant->timezone) === $tz)>{{ $tz }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('timezone')" class="mt-2" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Date format</label>
                            <select name="date_format" class="w-full rounded-lg border-gray-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach ($formats as $fmt => $example)
                                    <option value="{{ $fmt }}" @selected(old('date_format', $tenant->date_format) === $fmt)>{{ $example }} ({{ $fmt }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <p class="text-xs text-gray-400">Mosque contact details, logo and social links are managed under <a href="{{ route('mosque-profile.edit') }}" class="text-emerald-600 hover:underline">Mosque Profile</a>. Prayer calculation is under <a href="{{ route('prayer.settings') }}" class="text-emerald-600 hover:underline">Prayer Settings</a>.</p>

                    <x-primary-button>Save settings</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
