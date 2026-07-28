<x-platform-layout title="Overview">

    {{-- Hero: MRR + headline stats --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- MRR feature card --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 via-emerald-600 to-teal-700 p-6 text-white shadow-lg shadow-emerald-600/20 lg:col-span-1">
            <div class="absolute -right-6 -top-6 h-32 w-32 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-8 -left-4 h-28 w-28 rounded-full bg-white/5"></div>
            <div class="relative">
                <div class="text-xs font-medium uppercase tracking-wider text-emerald-100/90">Monthly Recurring Revenue</div>
                <div class="mt-2 text-4xl font-bold tracking-tight">৳ {{ number_format($mrr) }}</div>
                <div class="mt-1 text-sm text-emerald-100/80">from active subscriptions</div>
                <a href="{{ route('platform.invoices.index') }}" class="mt-5 inline-flex items-center gap-1 rounded-lg bg-white/15 px-3 py-1.5 text-sm font-medium backdrop-blur hover:bg-white/25">
                    View invoices
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                </a>
            </div>
        </div>

        {{-- Stat tiles --}}
        <div class="grid grid-cols-2 gap-5 lg:col-span-2">
            @php
                $tiles = [
                    ['label' => 'Total Mosques', 'value' => $total, 'accent' => 'text-slate-900', 'ring' => 'bg-slate-100 text-slate-600',
                     'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2M5 21H3m9-14h.01M9 21v-4a1 1 0 011-1h4a1 1 0 011 1v4'],
                    ['label' => 'Members', 'value' => $members, 'accent' => 'text-slate-900', 'ring' => 'bg-emerald-50 text-emerald-600',
                     'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4z'],
                    ['label' => 'Active', 'value' => $active, 'accent' => 'text-emerald-600', 'ring' => 'bg-emerald-50 text-emerald-600',
                     'icon' => 'M5 13l4 4L19 7'],
                    ['label' => 'On Trial', 'value' => $trial, 'accent' => 'text-amber-600', 'ring' => 'bg-amber-50 text-amber-600',
                     'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ];
            @endphp
            @foreach ($tiles as $t)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $t['label'] }}</div>
                            <div class="mt-2 text-3xl font-bold {{ $t['accent'] }}">{{ $t['value'] }}</div>
                        </div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $t['ring'] }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $t['icon'] }}" /></svg>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Billing & growth strip --}}
    <div class="mt-6 grid grid-cols-2 gap-5 lg:grid-cols-4">
        @php
            $strip = [
                ['label' => 'Collected this month', 'value' => '৳ '.number_format($collectedThisMonth), 'sub' => 'paid invoices', 'accent' => 'text-emerald-600', 'ring' => 'bg-emerald-50 text-emerald-600',
                 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1'],
                ['label' => 'Outstanding', 'value' => '৳ '.number_format($outstanding), 'sub' => 'pending invoices', 'accent' => 'text-slate-900', 'ring' => 'bg-slate-100 text-slate-600',
                 'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
                ['label' => 'Overdue', 'value' => $overdue, 'sub' => $overdue ? 'need chasing' : 'all clear', 'accent' => $overdue ? 'text-rose-600' : 'text-slate-900', 'ring' => $overdue ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-600',
                 'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
                ['label' => 'New this month', 'value' => $newThisMonth, 'sub' => 'mosques signed up', 'accent' => 'text-emerald-600', 'ring' => 'bg-emerald-50 text-emerald-600',
                 'icon' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
            ];
        @endphp
        @foreach ($strip as $s)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $s['label'] }}</div>
                        <div class="mt-2 text-2xl font-bold {{ $s['accent'] }}">{{ $s['value'] }}</div>
                        <div class="mt-0.5 text-xs text-slate-400">{{ $s['sub'] }}</div>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $s['ring'] }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $s['icon'] }}" /></svg>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Tenant health · plan mix · trials watch-list --}}
    <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Status breakdown --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">Tenant Health</h3>
            @php($max = max(1, $total))
            <div class="mt-5 space-y-4">
                @foreach ([['Active', $active, 'bg-emerald-500'], ['Trial', $trial, 'bg-amber-500'], ['Suspended', $suspended, 'bg-rose-500']] as [$label, $count, $bar])
                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-sm">
                            <span class="text-slate-600">{{ $label }}</span>
                            <span class="font-semibold text-slate-900">{{ $count }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $bar }}" style="width: {{ round(($count / $max) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Plan mix --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-800">Plan Mix</h3>
                @if ($activeCoupons)
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">{{ $activeCoupons }} active coupon{{ $activeCoupons === 1 ? '' : 's' }}</span>
                @endif
            </div>
            @php($planMax = max(1, $planMix->max() ?? 0))
            <div class="mt-5 space-y-4">
                @forelse ($planMix as $name => $count)
                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-sm">
                            <span class="text-slate-600">{{ $name }}</span>
                            <span class="font-semibold text-slate-900">{{ $count }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-indigo-500" style="width: {{ round(($count / $planMax) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No active subscriptions yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Trials ending soon --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-800">Trials Ending Soon</h3>
                <span class="text-xs text-slate-400">next 7 days</span>
            </div>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($trialsEndingSoon as $t)
                    <li>
                        <a href="{{ route('platform.tenants.show', $t) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 hover:bg-slate-50/60">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-slate-900">{{ $t->name }}</div>
                                <div class="truncate text-xs text-slate-400">{{ $t->slug }}</div>
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">{{ $t->trial_ends_at->diffForHumans(['short' => true]) }}</span>
                        </a>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-slate-400">No trials ending this week.</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- Recent mosques · recent invoices --}}
    <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-2">
        {{-- Recent mosques --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-800">Recent Mosques</h3>
                <a href="{{ route('platform.tenants.index') }}" class="text-sm font-medium text-emerald-600 hover:text-emerald-700">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($recent as $t)
                    @php($badge = ['active' => 'bg-emerald-50 text-emerald-700', 'trial' => 'bg-amber-50 text-amber-700', 'suspended' => 'bg-rose-50 text-rose-700'][$t->status] ?? 'bg-slate-100 text-slate-600')
                    <li>
                        <a href="{{ route('platform.tenants.show', $t) }}" class="flex items-center gap-3 py-3 hover:bg-slate-50/60 -mx-2 px-2 rounded-lg">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-600">
                                {{ strtoupper(substr($t->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium text-slate-900">{{ $t->name }}</div>
                                <div class="truncate text-xs text-slate-400">{{ $t->slug }}</div>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize {{ $badge }}">{{ $t->status }}</span>
                        </a>
                    </li>
                @empty
                    <li><x-empty-state icon="building" title="No mosques yet"
                        description="Onboarded tenants will appear here." size="sm" /></li>
                @endforelse
            </ul>
        </div>

        {{-- Recent invoices --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-800">Recent Invoices</h3>
                <a href="{{ route('platform.invoices.index') }}" class="text-sm font-medium text-emerald-600 hover:text-emerald-700">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($recentInvoices as $inv)
                    @php($ibadge = ['paid' => 'bg-emerald-50 text-emerald-700', 'pending' => 'bg-amber-50 text-amber-700', 'draft' => 'bg-slate-100 text-slate-600'][$inv->status] ?? 'bg-slate-100 text-slate-600')
                    <li class="flex items-center gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium text-slate-900">{{ $inv->tenant?->name ?? '—' }}</div>
                            <div class="truncate text-xs text-slate-400">{{ $inv->number }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-semibold text-slate-900">৳ {{ number_format($inv->total) }}</div>
                            <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize {{ $ibadge }}">{{ $inv->status }}</span>
                        </div>
                    </li>
                @empty
                    <li><x-empty-state icon="document" title="No invoices yet"
                        description="Issued invoices will appear here." size="sm" /></li>
                @endforelse
            </ul>
        </div>
    </div>

</x-platform-layout>
