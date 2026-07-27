<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Fundraising Campaigns') }}</h2>
            @can('donations.manage')
                <a href="{{ route('campaigns.create') }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">+ New Campaign</a>
            @endcan
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @forelse ($campaigns as $c)
                @php($pct = $c->progressPercent())
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="font-semibold text-gray-900">{{ $c->title }}</h3>
                                @unless ($c->is_active)<span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500">Inactive</span>@endunless
                            </div>
                            <div class="mt-0.5 text-xs text-gray-500">{{ $c->category?->name ?? 'No linked category' }}</div>
                        </div>
                        @can('donations.manage')
                            <div class="flex shrink-0 items-center gap-3 text-sm">
                                <a href="{{ route('campaigns.edit', $c) }}" class="text-emerald-700 hover:underline">Edit</a>
                                <form action="{{ route('campaigns.destroy', $c) }}" method="POST" onsubmit="return confirm('Delete this campaign?')">@csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline">Delete</button>
                                </form>
                            </div>
                        @endcan
                    </div>

                    <div class="mt-4">
                        <div class="flex items-baseline justify-between text-sm">
                            <span class="font-semibold text-emerald-700">@money($c->raisedAmount())</span>
                            <span class="text-gray-400">of @money($c->goal_amount)</span>
                        </div>
                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-gray-100">
                            <div class="h-2 rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
                        </div>
                        <div class="mt-1 text-xs text-gray-400">{{ $pct }}% funded</div>
                    </div>
                </div>
            @empty
                <div class="lg:col-span-2">
                    <x-empty-state icon="cash" title="No campaigns yet"
                        description="Create a fundraising campaign with a goal — progress is tracked from donations in its linked category."
                        :action="route('campaigns.create')" action-label="New Campaign"
                        :can="auth()->user()->can('donations.manage')" />
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
