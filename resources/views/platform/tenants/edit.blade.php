<x-platform-layout title="Edit Mosque">
    <x-slot:actions>
        <a href="{{ route('platform.tenants.show', $tenant) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back</a>
    </x-slot:actions>

    <div class="mx-auto max-w-2xl">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('platform.tenants.update', $tenant) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Mosque name</label>
                        <input name="name" value="{{ old('name', $tenant->name) }}" required autofocus
                               class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                        @error('name')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Subdomain (slug)</label>
                        <input name="slug" value="{{ old('slug', $tenant->slug) }}" required
                               class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                        <p class="mt-1.5 text-xs text-slate-400">Changing this updates the mosque’s primary subdomain.</p>
                        @error('slug')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Plan</label>
                        <select name="plan_id" required class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected(old('plan_id', $tenant->subscription?->plan_id) == $plan->id)>{{ $plan->name }} — ৳{{ number_format($plan->price_monthly) }}/mo</option>
                            @endforeach
                        </select>
                        @error('plan_id')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 p-5">
                    <h3 class="mb-4 text-sm font-semibold text-slate-700">Localization</h3>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Currency</label>
                            <input name="currency" value="{{ old('currency', $tenant->currency) }}" required maxlength="3"
                                   class="w-full rounded-lg border-slate-200 text-sm uppercase focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('currency')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Locale</label>
                            <input name="locale" value="{{ old('locale', $tenant->locale) }}" required
                                   class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('locale')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Timezone</label>
                            <input name="timezone" value="{{ old('timezone', $tenant->timezone) }}" required
                                   class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('timezone')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Date format</label>
                            <input name="date_format" value="{{ old('date_format', $tenant->date_format) }}"
                                   class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('date_format')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <x-primary-button>Save changes</x-primary-button>
                    <a href="{{ route('platform.tenants.show', $tenant) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-platform-layout>
