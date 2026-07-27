<x-platform-layout title="Generate Invoice">
    <div class="mx-auto max-w-xl">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('platform.invoices.store') }}" class="space-y-5">
                @csrf
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Mosque</label>
                    <select name="tenant_id" required class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($tenants as $t)
                            <option value="{{ $t->id }}">{{ $t->name }} — {{ $t->subscription?->plan?->name ?? 'no plan' }}</option>
                        @endforeach
                    </select>
                    @error('tenant_id')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Coupon code <span class="text-slate-400">(optional)</span></label>
                    <input name="coupon_code" value="{{ old('coupon_code') }}" class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                    @if ($coupons->isNotEmpty())
                        <p class="mt-1.5 text-xs text-slate-400">Active: {{ $coupons->pluck('code')->join(', ') }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-3 pt-1">
                    <x-primary-button>Generate</x-primary-button>
                    <a href="{{ route('platform.invoices.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-platform-layout>
