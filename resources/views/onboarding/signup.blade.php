<x-guest-layout>
    <div class="mb-6 text-center">
        <h1 class="text-lg font-semibold text-gray-900">Create your mosque workspace</h1>
        <p class="text-sm text-gray-500 mt-1">Start your 14-day free trial. No card required.</p>
    </div>

    <form method="POST" action="{{ route('onboarding.store') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="name" value="Mosque name" />
            <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name')" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="slug" value="Choose a subdomain" />
            <div class="mt-1 flex rounded-md shadow-sm">
                <input id="slug" name="slug" value="{{ old('slug') }}" required
                       class="block w-full rounded-l-md border-gray-300 text-sm" placeholder="peace" />
                <span class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-500">
                    .{{ config('tenancy.central_domains')[0] ?? 'localhost' }}
                </span>
            </div>
            <x-input-error :messages="$errors->get('slug')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="plan_id" value="Plan" />
            <select id="plan_id" name="plan_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm text-sm" required>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>
                        {{ $plan->name }} — ৳{{ number_format($plan->price_monthly) }}/mo
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('plan_id')" class="mt-2" />
        </div>

        <hr class="border-gray-100" />

        <div>
            <x-input-label for="admin_name" value="Your name" />
            <x-text-input id="admin_name" name="admin_name" class="mt-1 block w-full" :value="old('admin_name')" required />
            <x-input-error :messages="$errors->get('admin_name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="admin_email" value="Your email" />
            <x-text-input id="admin_email" name="admin_email" type="email" class="mt-1 block w-full" :value="old('admin_email')" required />
            <x-input-error :messages="$errors->get('admin_email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="admin_password" value="Password" />
            <x-text-input id="admin_password" name="admin_password" type="password" class="mt-1 block w-full" required />
            <x-input-error :messages="$errors->get('admin_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="admin_password_confirmation" value="Confirm password" />
            <x-text-input id="admin_password_confirmation" name="admin_password_confirmation" type="password" class="mt-1 block w-full" required />
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:underline">Already have a workspace? Log in</a>
            <x-primary-button>Create workspace</x-primary-button>
        </div>
    </form>
</x-guest-layout>
