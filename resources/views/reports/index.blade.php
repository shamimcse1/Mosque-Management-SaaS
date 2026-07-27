<x-app-layout>
    <x-slot name="header"><h1 class="text-lg font-semibold text-gray-900">{{ __('Reports') }}</h1></x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8">
        <div class="mx-auto max-w-5xl">
            @php
                $reports = [
                    ['Donation Report', 'reports.donations', 'Contributions by donor, category & method', 'emerald'],
                    ['Income Report', 'reports.incomes', 'All recorded income in a period', 'emerald'],
                    ['Expense Report', 'reports.expenses', 'All recorded expenses in a period', 'rose'],
                    ['Member Report', 'reports.members', 'Full member roster', 'indigo'],
                    ['Staff Report', 'reports.staff', 'Staff & payroll overview', 'indigo'],
                    ['Event Report', 'reports.events', 'Events with registration counts', 'amber'],
                    ['Asset Report', 'reports.assets', 'Inventory with lifetime cost', 'slate'],
                ];
            @endphp
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($reports as [$title, $route, $desc, $color])
                    <a href="{{ route($route) }}" class="group rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
                        <div class="flex items-center justify-between">
                            <div class="font-semibold text-gray-900">{{ $title }}</div>
                            <svg class="h-5 w-5 text-gray-300 transition group-hover:text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">{{ $desc }}</p>
                    </a>
                @endforeach
                <a href="{{ route('finance.reports.profit_loss') }}" class="group rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
                    <div class="flex items-center justify-between"><div class="font-semibold text-gray-900">Profit &amp; Loss</div><svg class="h-5 w-5 text-gray-300 group-hover:text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg></div>
                    <p class="mt-1 text-sm text-gray-500">Income vs expense summary (with PDF)</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
