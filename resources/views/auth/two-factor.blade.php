<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Two-Factor Authentication') }}</h1>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8">
        <div class="mx-auto max-w-xl">
            @if (session('status'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                @if ($user->twoFactorEnabled())
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        </span>
                        <div>
                            <div class="font-semibold text-gray-900">2FA is enabled</div>
                            <div class="text-sm text-gray-500">You'll be asked for a code from your authenticator app when you log in.</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-6">
                        @csrf @method('DELETE')
                        <button class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">Disable 2FA</button>
                    </form>
                @elseif ($qr)
                    <p class="text-sm text-gray-600">Scan this QR code with an authenticator app (Google Authenticator, Authy, …), then enter the 6-digit code to confirm.</p>
                    <div class="mt-4 flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                        <div class="rounded-xl border border-gray-200 p-3">{!! $qr !!}</div>
                        <div class="flex-1">
                            <div class="text-xs text-gray-400">Or enter this key manually:</div>
                            <code class="mt-1 block break-all rounded-lg bg-gray-50 p-2 text-sm">{{ $user->two_factor_secret }}</code>
                            <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-4 flex items-end gap-3">
                                @csrf
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Verification code</label>
                                    <input name="code" inputmode="numeric" autocomplete="one-time-code" class="mt-1 w-40 rounded-lg border-gray-200 text-sm" />
                                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                                </div>
                                <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Confirm</button>
                            </form>
                        </div>
                    </div>
                @else
                    <p class="text-sm text-gray-600">Add an extra layer of security to your account. You'll enter a one-time code from an authenticator app each time you sign in.</p>
                    <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-6">
                        @csrf
                        <button class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Enable 2FA</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
