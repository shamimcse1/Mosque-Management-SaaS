<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Enter the 6-digit code from your authenticator app to finish signing in.
    </div>

    <form method="POST" action="{{ route('two-factor.challenge.store') }}">
        @csrf
        <div>
            <x-input-label for="code" :value="__('Authentication code')" />
            <x-text-input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                          class="mt-1 block w-full" autofocus />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="mt-4 flex items-center justify-end">
            <x-primary-button>{{ __('Verify') }}</x-primary-button>
        </div>
    </form>
</x-guest-layout>
