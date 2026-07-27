<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Assets') }}</h2>
            @can('assets.manage')
                <a href="{{ route('assets.create') }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">+ Asset</a>
            @endcan
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <form method="GET" class="p-4 border-b flex gap-3">
                    <select name="category" class="border-gray-300 rounded-lg shadow-sm text-sm" onchange="this.form.submit()">
                        <option value="">All categories</option>
                        @foreach (\App\Modules\Asset\Models\Asset::CATEGORIES as $c)
                            <option value="{{ $c }}" @selected(request('category') === $c)>{{ ucwords(str_replace('_', ' ', $c)) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="border-gray-300 rounded-lg shadow-sm text-sm" onchange="this.form.submit()">
                        <option value="">All statuses</option>
                        @foreach (\App\Modules\Asset\Models\Asset::STATUSES as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </form>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr><th class="px-6 py-3">Asset</th><th class="px-6 py-3">Category</th><th class="px-6 py-3">Location</th><th class="px-6 py-3">Status</th><th class="px-6 py-3">Warranty</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($assets as $asset)
                            <tr class="hover:bg-gray-50 cursor-pointer" onclick="window.location='{{ route('assets.show', $asset) }}'">
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $asset->name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ ucwords(str_replace('_', ' ', $asset->category)) }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $asset->location ?: '—' }}</td>
                                <td class="px-6 py-3">
                                    @php($c = ['in_use'=>'bg-emerald-100 text-emerald-800','in_repair'=>'bg-amber-100 text-amber-800','retired'=>'bg-gray-100 text-gray-600'][$asset->status])
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $c }}">{{ ucwords(str_replace('_', ' ', $asset->status)) }}</span>
                                </td>
                                <td class="px-6 py-3">
                                    @if ($asset->underWarranty())
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-800">Until {{ $asset->warranty_until->format('M Y') }}</span>
                                    @elseif ($asset->warranty_until)
                                        <span class="text-xs text-gray-400">Expired</span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-4">
                                @if (request()->filled('category') || request()->filled('status'))
                                    <x-empty-state icon="inbox" title="No assets match your filters"
                                        description="Try a different category or status, or clear the filters."
                                        :action="route('assets.index')" action-label="Clear filters" action-icon="reset" />
                                @else
                                    <x-empty-state icon="building" title="No assets yet"
                                        description="Add mosque property and equipment to track value and maintenance."
                                        :action="route('assets.create')" action-label="Add Asset"
                                        :can="auth()->user()->can('assets.manage')" />
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                <div class="p-4">{{ $assets->links() }}</div>
            </div>
        </div>
</x-app-layout>
