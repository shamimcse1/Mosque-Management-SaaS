<x-platform-layout title="Coupons">
    <div class="mx-auto max-w-4xl space-y-5">
        {{-- Create --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-sm font-semibold text-slate-800">New coupon</h3>
            <form method="POST" action="{{ route('platform.coupons.store') }}" class="grid grid-cols-2 items-end gap-3 sm:grid-cols-5">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Code</label>
                    <input name="code" required class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Type</label>
                    <select name="type" class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"><option value="percent">Percent %</option><option value="fixed">Fixed ৳</option></select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Value</label>
                    <input name="value" type="number" step="0.01" min="0" required class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Max uses</label>
                    <input name="max_redemptions" type="number" min="1" placeholder="∞" class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                </div>
                <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Add</button>
                @error('code')<p class="col-span-5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead><tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-400"><th class="px-6 py-3">Code</th><th class="px-6 py-3">Discount</th><th class="px-6 py-3">Used</th><th class="px-6 py-3">Active</th><th class="px-6 py-3"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($coupons as $coupon)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-3.5 font-mono font-medium text-slate-900">{{ $coupon->code }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $coupon->type === 'percent' ? $coupon->value.'%' : '৳'.number_format((float)$coupon->value, 2) }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $coupon->redeemed_count }}{{ $coupon->max_redemptions ? '/'.$coupon->max_redemptions : '' }}</td>
                            <td class="px-6 py-3.5">
                                @if ($coupon->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">Off</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <form action="{{ route('platform.coupons.destroy', $coupon) }}" method="POST" onsubmit="return confirm('Delete coupon?')">@csrf @method('DELETE')<button class="text-sm font-medium text-rose-600 hover:text-rose-700">Delete</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-4">
                            <x-empty-state icon="ticket" title="No coupons yet"
                                description="Create a coupon above to offer discounts to tenants." />
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="border-t border-slate-100 p-4">{{ $coupons->links() }}</div>
        </div>
    </div>
</x-platform-layout>
