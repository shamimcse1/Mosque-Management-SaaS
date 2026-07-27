@php
    $tenant = app('tenant.context')->get();
    $plan = $tenant?->subscription?->plan;
    $entitlements = app(\App\Modules\Entitlement\Services\Entitlements::class);
    $memberUsed = \App\Modules\Member\Models\Member::count();
    $memberLimit = $entitlements->quota('members');
    $modules = collect(config('features.features'))->filter(fn ($meta, $key) => $entitlements->can($key));
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-gray-900">{{ $tenant?->name ?? 'Dashboard' }}</h1>
            <p class="text-xs text-gray-400">Assalamu Alaikum, {{ auth()->user()->name }}</p>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">

        {{-- Stat cards --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Plan</div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                    </span>
                </div>
                <div class="mt-3 text-2xl font-bold text-gray-900">{{ $plan?->name ?? '—' }}</div>
                <div class="mt-0.5 text-xs capitalize text-gray-400">Status: {{ $tenant?->status }}</div>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Members</div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4z" /></svg>
                    </span>
                </div>
                <div class="mt-3 text-2xl font-bold text-gray-900">{{ $memberUsed }}<span class="text-base font-medium text-gray-300"> / {{ $memberLimit < 0 ? '∞' : $memberLimit }}</span></div>
                @if ($memberLimit >= 0)
                    <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $memberLimit ? ($memberUsed / $memberLimit) * 100 : 0) }}%"></div>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Enabled Modules</div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                    </span>
                </div>
                <div class="mt-3 text-2xl font-bold text-gray-900">{{ $modules->count() }}<span class="text-base font-medium text-gray-300"> / {{ count(config('features.features')) }}</span></div>
                <div class="mt-0.5 text-xs text-gray-400">available on your plan</div>
            </div>
        </div>

        {{-- Modules grid --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-sm font-semibold text-gray-800">Your Modules</h3>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($modules as $key => $meta)
                    <div class="rounded-xl border border-gray-100 bg-gray-50/70 px-4 py-3">
                        <div class="text-sm font-medium text-gray-800">{{ $meta['label'] }}</div>
                        <div class="text-[11px] text-gray-400">{{ $key }}</div>
                    </div>
                @endforeach
            </div>
        </div>

    </div>
</x-app-layout>
