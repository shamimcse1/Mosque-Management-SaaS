<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Mosque Profile') }}</h2>
            @feature('website.public')
                <a href="/" target="_blank" class="text-sm text-emerald-700 hover:underline">View public site ↗</a>
            @endfeature
        </div>
    </x-slot>

    <div class="max-w-4xl px-4 py-6 sm:px-8 sm:py-8">
            @if (session('status'))
                <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('mosque-profile.update') }}" class="space-y-6">
                    @csrf @method('PUT')

                    <div>
                        <x-input-label for="about" value="About the mosque" />
                        <textarea id="about" name="about" rows="3" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('about', $profile->about) }}</textarea>
                        <x-input-error :messages="$errors->get('about')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="address" value="Address" />
                            <x-text-input id="address" name="address" class="mt-1 block w-full" :value="old('address', $profile->address)" />
                        </div>
                        <div>
                            <x-input-label for="phone" value="Phone" />
                            <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $profile->phone)" />
                        </div>
                        <div>
                            <x-input-label for="email" value="Email" />
                            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $profile->email)" />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="website" value="Website" />
                            <x-text-input id="website" name="website" class="mt-1 block w-full" :value="old('website', $profile->website)" placeholder="https://" />
                            <x-input-error :messages="$errors->get('website')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="bank_info" value="Bank details (shown on the Donate page)" />
                        <textarea id="bank_info" name="bank_info" rows="3" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('bank_info', $profile->bank_info) }}</textarea>
                    </div>

                    <div>
                        <x-input-label for="livestream_url" value="Live stream URL (YouTube/Facebook)" />
                        <x-text-input id="livestream_url" name="livestream_url" class="mt-1 block w-full" :value="old('livestream_url', $profile->livestream_url)" placeholder="https://youtube.com/watch?v=..." />
                        <x-input-error :messages="$errors->get('livestream_url')" class="mt-2" />
                        <p class="mt-1 text-xs text-gray-400">Shown on the public Live page when the Live Stream section is enabled.</p>
                    </div>

                    @feature('website.public')
                        <div class="rounded-lg border border-gray-200 bg-gray-50/60 p-4">
                            <div class="text-sm font-medium text-gray-900">Public website sections</div>
                            <p class="mt-0.5 text-xs text-gray-500">Choose what appears on your public site.</p>
                            {{-- Marker so the controller knows the section manager was submitted. --}}
                            <input type="hidden" name="sections_present" value="1">
                            <div class="mt-3 space-y-3">
                                @foreach (config('website.sections') as $key => $meta)
                                    @php($field = $key === 'donate' ? 'donate_public_visible' : "sections[$key]")
                                    <label class="flex items-start gap-3">
                                        {{-- Hidden field guarantees a value submits even when unchecked. --}}
                                        <input type="hidden" name="{{ $field }}" value="0">
                                        <input type="checkbox" name="{{ $field }}" value="1"
                                               @checked($tenant?->showsSection($key))
                                               class="mt-0.5 rounded border-gray-300 text-emerald-600">
                                        <span>
                                            <span class="block text-sm font-medium text-gray-900">{{ $meta['label'] }}</span>
                                            <span class="mt-0.5 block text-xs text-gray-500">{{ $meta['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endfeature

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="fb" value="Facebook" />
                            <x-text-input id="fb" name="socials[facebook]" class="mt-1 block w-full" :value="old('socials.facebook', $profile->socials['facebook'] ?? '')" />
                        </div>
                        <div>
                            <x-input-label for="yt" value="YouTube" />
                            <x-text-input id="yt" name="socials[youtube]" class="mt-1 block w-full" :value="old('socials.youtube', $profile->socials['youtube'] ?? '')" />
                        </div>
                    </div>

                    <x-primary-button>Save profile</x-primary-button>
                </form>
            </div>
        </div>
</x-app-layout>
