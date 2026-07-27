<x-platform-layout :title="$tenant->name">
    <x-slot:actions>
        <a href="{{ route('platform.tenants.edit', $tenant) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
        <a href="{{ route('platform.tenants.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back</a>
    </x-slot:actions>

    <div class="mx-auto max-w-3xl space-y-5">
        {{-- Header card --}}
        <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 text-xl font-bold text-white">
                {{ strtoupper(substr($tenant->name, 0, 1)) }}
            </div>
            <div class="flex-1">
                <div class="text-lg font-semibold text-slate-900">{{ $tenant->name }}</div>
                <div class="text-sm text-slate-400">{{ $tenant->domains->pluck('hostname')->join(', ') ?: $tenant->slug }}</div>
            </div>
            @php($badge = ['active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'trial' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'suspended' => 'bg-rose-50 text-rose-700 ring-rose-600/20'][$tenant->status] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20')
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium capitalize ring-1 ring-inset {{ $badge }}">{{ $tenant->status }}</span>
        </div>

        {{-- Details --}}
        <div class="grid grid-cols-1 gap-4 rounded-2xl border border-slate-200 bg-white p-6 text-sm shadow-sm sm:grid-cols-2">
            <div><dt class="text-slate-400">Plan</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $tenant->subscription?->plan?->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-400">Currency</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $tenant->currency }}</dd></div>
            <div><dt class="text-slate-400">Trial ends</dt><dd class="mt-0.5 font-medium text-slate-900">{{ optional($tenant->trial_ends_at)->toDayDateTimeString() ?? '—' }}</dd></div>
            <div><dt class="text-slate-400">Created</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $tenant->created_at->format('d M Y') }}</dd></div>
        </div>

        {{-- Public site configuration --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Public website</h3>
            <div class="mt-4 flex items-center justify-between gap-4">
                <div>
                    <div class="text-sm font-medium text-slate-800">Donate section</div>
                    <div class="mt-0.5 text-xs text-slate-500">Show or hide the “Donate” button, nav link, and public donate page.</div>
                </div>
                <div class="flex items-center gap-3">
                    @if ($tenant->donate_public_visible)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Visible
                        </span>
                        <form action="{{ route('platform.tenants.donate-toggle', $tenant) }}" method="POST">@csrf
                            <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Hide</button>
                        </form>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500 ring-1 ring-inset ring-slate-500/20">
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Hidden
                        </span>
                        <form action="{{ route('platform.tenants.donate-toggle', $tenant) }}" method="POST">@csrf
                            <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Show</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @if ($tenant->status === 'suspended')
                <form action="{{ route('platform.tenants.activate', $tenant) }}" method="POST">@csrf
                    <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Activate</button>
                </form>
            @else
                <form action="{{ route('platform.tenants.suspend', $tenant) }}" method="POST">@csrf
                    <button class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600">Suspend</button>
                </form>
            @endif
            <form action="{{ route('platform.tenants.destroy', $tenant) }}" method="POST" onsubmit="return confirm('Delete this mosque? (soft delete)')">@csrf @method('DELETE')
                <button class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">Delete</button>
            </form>
        </div>
    </div>
</x-platform-layout>
