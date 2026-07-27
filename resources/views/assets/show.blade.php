<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ $asset->name }}</h2>
            <div class="flex items-center gap-3">
                @can('assets.manage')<a href="{{ route('assets.edit', $asset) }}" class="text-sm text-emerald-700 hover:underline">Edit</a>@endcan
                <a href="{{ route('assets.index') }}" class="text-sm text-gray-600 hover:underline">← Back</a>
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div><dt class="text-gray-500">Category</dt><dd class="font-medium">{{ ucwords(str_replace('_', ' ', $asset->category)) }}</dd></div>
                <div><dt class="text-gray-500">Serial #</dt><dd class="font-medium">{{ $asset->serial_no ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Location</dt><dd class="font-medium">{{ $asset->location ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Status</dt><dd class="font-medium">{{ ucwords(str_replace('_', ' ', $asset->status)) }}</dd></div>
                <div><dt class="text-gray-500">Purchased</dt><dd class="font-medium">{{ optional($asset->purchase_date)->format('d M Y') ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Purchase cost</dt><dd class="font-medium">{{ $asset->purchase_cost ? money($asset->purchase_cost) : '—' }}</dd></div>
                <div>
                    <dt class="text-gray-500">Warranty</dt>
                    <dd class="font-medium">
                        @if ($asset->underWarranty())
                            <span class="text-emerald-700">Until {{ $asset->warranty_until->format('d M Y') }}</span>
                        @elseif ($asset->warranty_until)
                            <span class="text-gray-500">Expired {{ $asset->warranty_until->format('M Y') }}</span>
                        @else — @endif
                    </dd>
                </div>
                <div><dt class="text-gray-500">Lifetime cost</dt><dd class="font-medium">@money($asset->totalCost())</dd></div>
            </div>

            {{-- Maintenance history --}}
            <div class="bg-white shadow-sm rounded-lg p-5">
                <h3 class="font-semibold text-gray-800 mb-3 text-sm">Maintenance History</h3>
                <table class="w-full text-sm mb-4">
                    <thead class="text-xs uppercase text-gray-500 text-left">
                        <tr><th class="py-2">Date</th><th class="py-2">Description</th><th class="py-2">By</th><th class="py-2 text-right">Cost</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($asset->maintenances as $m)
                            <tr>
                                <td class="py-2 text-gray-500">{{ $m->performed_on->format('d M Y') }}</td>
                                <td class="py-2">{{ $m->description }}</td>
                                <td class="py-2 text-gray-600">{{ $m->performed_by ?: '—' }}</td>
                                <td class="py-2 text-right">@money($m->cost)</td>
                                <td class="py-2 text-right">@can('assets.manage')<form action="{{ route('assets.maintenances.destroy', [$asset, $m]) }}" method="POST" onsubmit="return confirm('Remove?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline text-xs">✕</button></form>@endcan</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-2"><x-empty-state icon="clipboard" title="No maintenance logged" size="sm" /></td></tr>
                        @endforelse
                    </tbody>
                </table>

                @can('assets.manage')
                    <form action="{{ route('assets.maintenances.store', $asset) }}" method="POST" class="border-t pt-4 grid grid-cols-2 sm:grid-cols-4 gap-2 items-end">
                        @csrf
                        <input type="date" name="performed_on" value="{{ now()->format('Y-m-d') }}" required class="border-gray-300 rounded-lg text-sm" />
                        <input name="description" placeholder="Description" required class="border-gray-300 rounded-lg text-sm" />
                        <input name="performed_by" placeholder="Vendor / technician" class="border-gray-300 rounded-lg text-sm" />
                        <input type="number" name="cost" step="0.01" min="0" placeholder="Cost" class="border-gray-300 rounded-lg text-sm" />
                        <div class="col-span-2 sm:col-span-4"><x-primary-button>Log maintenance</x-primary-button></div>
                        @error('description') <p class="col-span-4 text-xs text-red-600">{{ $message }}</p> @enderror
                    </form>
                @endcan
            </div>
        </div>
</x-app-layout>
