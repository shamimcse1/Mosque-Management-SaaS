<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-gray-900">{{ $tenant?->name ?? 'Dashboard' }}</h1>
            <p class="text-xs text-gray-400">Assalamu Alaikum, {{ auth()->user()->name }} · {{ now()->format('l, d M Y') }}</p>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">

        {{-- KPI cards --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @if ($show['members'])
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
                    @else
                        <div class="mt-0.5 text-xs text-gray-400">registered</div>
                    @endif
                </div>
            @endif

            @if ($show['staff'])
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Active Staff</div>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </span>
                    </div>
                    <div class="mt-3 text-2xl font-bold text-gray-900">{{ $staffCount }}</div>
                    <div class="mt-0.5 text-xs text-gray-400">imams &amp; staff</div>
                </div>
            @endif

            @if ($show['donations'])
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Donations (this month)</div>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        </span>
                    </div>
                    <div class="mt-3 text-2xl font-bold text-emerald-700">@money($donationsMonth)</div>
                    <div class="mt-0.5 text-xs text-gray-400">received since {{ now()->startOfMonth()->format('d M') }}</div>
                </div>
            @endif

            @if ($show['finance'])
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Net (this month)</div>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                        </span>
                    </div>
                    <div class="mt-3 text-2xl font-bold {{ $finance['net'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">@money($finance['net'])</div>
                    <div class="mt-0.5 text-xs text-gray-400">income + donations − expenses</div>
                </div>
            @endif
        </div>

        {{-- Quick actions --}}
        @php($actions = collect([
            ['members',       'members.manage',       'members.create',       'Add member'],
            ['donations',     'donations.manage',     'donations.create',     'Record donation'],
            ['events',        'events.manage',        'events.create',        'New event'],
            ['announcements', 'announcements.manage', 'announcements.create', 'Post announcement'],
        ])->filter(fn ($a) => ($show[$a[0]] ?? false) && auth()->user()->can($a[1])))
        @if ($actions->isNotEmpty())
            <div class="flex flex-wrap gap-2">
                @foreach ($actions as $a)
                    <a href="{{ route($a[2]) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                        <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        {{ $a[3] }}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Main column --}}
            <div class="space-y-6 lg:col-span-2">
                @if ($show['finance'])
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h3 class="mb-4 text-sm font-semibold text-gray-800">Finance — {{ now()->format('F') }}</h3>
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div><div class="text-xs text-gray-400">Income</div><div class="mt-1 font-semibold text-gray-900">@money($finance['income'])</div></div>
                            <div><div class="text-xs text-gray-400">Donations</div><div class="mt-1 font-semibold text-emerald-700">@money($finance['donations'])</div></div>
                            <div><div class="text-xs text-gray-400">Expenses</div><div class="mt-1 font-semibold text-rose-600">@money($finance['expense'])</div></div>
                            <div><div class="text-xs text-gray-400">Net</div><div class="mt-1 font-semibold {{ $finance['net'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">@money($finance['net'])</div></div>
                        </div>
                    </div>
                @endif

                @if ($show['events'])
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-gray-800">Upcoming events</h3>
                            <a href="{{ route('events.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">View all</a>
                        </div>
                        <ul class="divide-y divide-gray-50 text-sm">
                            @forelse ($upcomingEvents as $event)
                                <li class="flex items-center justify-between gap-3 py-2.5">
                                    <span class="min-w-0"><span class="font-medium text-gray-900">{{ $event->title }}</span>
                                        @if ($event->location)<span class="text-gray-400"> · {{ $event->location }}</span>@endif
                                    </span>
                                    <span class="shrink-0 text-xs text-gray-500">{{ $event->starts_at->format('d M, g:i A') }}</span>
                                </li>
                            @empty
                                <li class="py-3 text-gray-400">No upcoming events.</li>
                            @endforelse
                        </ul>
                    </div>
                @endif

                @if ($show['donations'])
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-gray-800">Recent donations</h3>
                            <a href="{{ route('donations.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">View all</a>
                        </div>
                        <ul class="divide-y divide-gray-50 text-sm">
                            @forelse ($recentDonations as $d)
                                <li class="flex items-center justify-between gap-3 py-2.5">
                                    <span class="min-w-0"><span class="font-medium text-gray-900">{{ $d->donorLabel() }}</span>
                                        @if ($d->category)<span class="text-gray-400"> · {{ $d->category->name }}</span>@endif
                                    </span>
                                    <span class="shrink-0"><span class="font-semibold text-gray-900">@money($d->amount)</span> <span class="text-xs text-gray-400">{{ $d->received_at->format('d M') }}</span></span>
                                </li>
                            @empty
                                <li class="py-3 text-gray-400">No donations yet.</li>
                            @endforelse
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
                @if ($show['prayer'] && ($prayerSchedule ?? null))
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="mb-3 flex items-baseline justify-between">
                            <h3 class="text-sm font-semibold text-gray-800">Today's prayers</h3>
                            <span class="text-xs text-emerald-700">{{ $prayerSchedule['hijri'] }}</span>
                        </div>
                        <table class="w-full text-sm">
                            @foreach ($prayerSchedule['prayers'] as $name => $p)
                                <tr class="border-b border-gray-50">
                                    <td class="py-2 font-medium capitalize text-gray-700">{{ $name }}</td>
                                    <td class="py-2 text-right text-gray-900">{{ $p['azan']->format('g:i A') }}</td>
                                    <td class="py-2 text-right text-xs text-gray-400">Iqamah {{ $p['iqamah']->format('g:i A') }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                @endif

                @if ($show['announcements'])
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h3 class="mb-3 text-sm font-semibold text-gray-800">Announcements</h3>
                        <ul class="space-y-3 text-sm">
                            @forelse ($recentAnnouncements as $a)
                                <li>
                                    <div class="font-medium text-gray-900">{{ $a->title }}</div>
                                    <div class="text-xs text-gray-400">{{ optional($a->published_at)->format('d M Y') }}</div>
                                </li>
                            @empty
                                <li class="text-gray-400">No announcements.</li>
                            @endforelse
                        </ul>
                    </div>
                @endif

                @if ($show['janazah'] && $scheduledJanazah->isNotEmpty())
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h3 class="mb-3 text-sm font-semibold text-gray-800">Scheduled janazah</h3>
                        <ul class="space-y-3 text-sm">
                            @foreach ($scheduledJanazah as $j)
                                <li>
                                    <div class="font-medium text-gray-900">{{ $j->deceased_name }}</div>
                                    <div class="text-xs text-gray-400">{{ optional($j->janazah_at)->format('D, d M · g:i A') ?? 'To be announced' }}@if ($j->burial_location) · {{ $j->burial_location }}@endif</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        {{-- Plan & modules --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-800">Your plan</h3>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">{{ $plan?->name ?? '—' }} · <span class="capitalize">{{ $tenant?->status }}</span></span>
            </div>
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
