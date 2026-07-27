@extends('public.layout')

@section('title', 'Zakat Calculator')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Zakat Calculator</h1>
        <p class="mt-1 text-sm text-gray-500">Estimate your Zakat for {{ $tenant?->name }}.</p>
    </section>

    <div x-data="zakat()">
        <div class="bg-white shadow-sm rounded-xl p-6 sm:p-8 space-y-5">
            <p class="text-sm text-gray-500">Zakat is 2.5% of net zakatable wealth held for one lunar year, payable when it meets or exceeds the <em>nisab</em> threshold.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ([['cash','Cash & bank'],['gold','Gold value'],['silver','Silver value'],['business','Business assets'],['investments','Investments / receivables']] as [$k,$label])
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ $label }}</label>
                        <input type="number" min="0" step="0.01" x-model.number="f.{{ $k }}" @input="calc()" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                    </div>
                @endforeach
                <div>
                    <label class="block text-sm font-medium text-rose-700">Debts / liabilities</label>
                    <input type="number" min="0" step="0.01" x-model.number="f.debts" @input="calc()" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nisab threshold</label>
                    <input type="number" min="0" step="0.01" x-model.number="f.nisab" @input="calc()" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                    <p class="mt-1 text-xs text-gray-400">Value of 612.36g silver or 87.48g gold.</p>
                </div>
            </div>

            <div class="rounded-xl bg-emerald-50 p-5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">Net zakatable wealth</span>
                    <span class="font-semibold text-gray-900" x-text="fmt(net)"></span>
                </div>
                <div class="mt-3 flex items-center justify-between border-t border-emerald-200 pt-3">
                    <span class="font-semibold text-emerald-800">Zakat due (2.5%)</span>
                    <span class="text-2xl font-bold text-emerald-700" x-text="fmt(zakat)"></span>
                </div>
                <p class="mt-2 text-xs text-gray-500" x-show="net < f.nisab" x-cloak>Your net wealth is below the nisab — no zakat is due.</p>
            </div>

            @if ($tenant?->showsSection('donate'))
                <a href="{{ route('public.donate') }}" class="inline-flex rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Give your Zakat</a>
            @endif
        </div>
    </div>

    <script>
        function zakat() {
            return {
                f: { cash: 0, gold: 0, silver: 0, business: 0, investments: 0, debts: 0, nisab: 0 },
                net: 0, zakat: 0,
                calc() {
                    const assets = this.f.cash + this.f.gold + this.f.silver + this.f.business + this.f.investments;
                    this.net = Math.max(0, assets - this.f.debts);
                    this.zakat = this.net >= this.f.nisab && this.f.nisab > 0 ? this.net * 0.025 : 0;
                },
                fmt(n) { return new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n || 0); },
            };
        }
    </script>
@endsection
