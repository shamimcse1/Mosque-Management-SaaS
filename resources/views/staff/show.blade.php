<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ $staff->name }}</h2>
            <div class="flex items-center gap-3">
                @can('staff.manage')
                    <a href="{{ route('staff.edit', $staff) }}" class="text-sm text-emerald-700 hover:underline">Edit</a>
                @endcan
                <a href="{{ route('staff.index') }}" class="text-sm text-gray-600 hover:underline">← Back</a>
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            {{-- Profile --}}
            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div><dt class="text-gray-500">Designation</dt><dd class="font-medium">{{ $staff->designation ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Phone</dt><dd class="font-medium">{{ $staff->phone ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Monthly Salary</dt><dd class="font-medium">@money($staff->monthly_salary)</dd></div>
                <div><dt class="text-gray-500">Status</dt><dd class="font-medium capitalize">{{ $staff->status }}</dd></div>
                @if ($staff->performance_note)
                    <div class="col-span-full"><dt class="text-gray-500">Performance notes</dt><dd class="mt-1 text-gray-700">{{ $staff->performance_note }}</dd></div>
                @endif
            </div>

            {{-- Attendance --}}
            <div class="bg-white shadow-sm rounded-lg p-5">
                <h3 class="font-semibold text-gray-800 mb-3 text-sm">Attendance</h3>
                @can('staff.manage')
                    <form action="{{ route('staff.attendance.store', $staff) }}" method="POST" class="mb-4 grid grid-cols-2 sm:grid-cols-4 gap-2 items-end">
                        @csrf
                        <input type="date" name="date" value="{{ now()->format('Y-m-d') }}" required class="border-gray-300 rounded-lg text-sm" />
                        <select name="status" class="border-gray-300 rounded-lg text-sm">
                            @foreach (\App\Modules\Staff\Models\StaffAttendance::STATUSES as $st)
                                <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                        <input name="note" placeholder="Note" class="border-gray-300 rounded-lg text-sm" />
                        <x-primary-button>Mark</x-primary-button>
                    </form>
                @endcan
                <div class="flex flex-wrap gap-1.5">
                    @forelse ($staff->attendances as $a)
                        @php($c = ['present'=>'bg-emerald-100 text-emerald-800','absent'=>'bg-rose-100 text-rose-800','leave'=>'bg-amber-100 text-amber-800'][$a->status])
                        <span class="inline-flex items-center rounded-md px-2 py-1 text-xs {{ $c }}" title="{{ ucfirst($a->status) }}{{ $a->note ? ' — '.$a->note : '' }}">{{ $a->date->format('d M') }}</span>
                    @empty
                        <span class="text-sm text-gray-400">No attendance recorded.</span>
                    @endforelse
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                {{-- Salary history --}}
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800 mb-3">Salary Payments</h3>
                    <table class="w-full text-sm mb-4">
                        <thead class="text-xs uppercase text-gray-500 text-left">
                            <tr><th class="py-2">Month</th><th class="py-2 text-right">Amount</th><th class="py-2">Paid</th><th></th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($staff->salaries as $s)
                                <tr>
                                    <td class="py-2">{{ $s->period }}</td>
                                    <td class="py-2 text-right">@money($s->amount)</td>
                                    <td class="py-2 text-gray-500">{{ $s->paid_at->format('d M Y') }}</td>
                                    <td class="py-2 text-right">
                                        @can('staff.manage')
                                            <form action="{{ route('staff.salaries.destroy', [$staff, $s]) }}" method="POST" onsubmit="return confirm('Remove?')">
                                                @csrf @method('DELETE')
                                                <button class="text-red-600 hover:underline text-xs">✕</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-2"><x-empty-state icon="cash" title="No payments recorded" size="sm" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    @can('staff.manage')
                        <form action="{{ route('staff.salaries.store', $staff) }}" method="POST" class="border-t pt-4 grid grid-cols-2 gap-2">
                            @csrf
                            <input type="month" name="period" required class="border-gray-300 rounded-lg text-sm" />
                            <input type="number" name="amount" step="0.01" min="0.01" placeholder="Amount"
                                   value="{{ $staff->monthly_salary }}" required class="border-gray-300 rounded-lg text-sm" />
                            <select name="method" class="border-gray-300 rounded-lg text-sm">
                                <option value="cash">Cash</option><option value="bank">Bank</option>
                            </select>
                            <input type="date" name="paid_at" value="{{ now()->format('Y-m-d') }}" required class="border-gray-300 rounded-lg text-sm" />
                            <div class="col-span-2"><x-primary-button>Record payment</x-primary-button></div>
                            @error('period') <p class="col-span-2 text-xs text-red-600">{{ $message }}</p> @enderror
                        </form>
                    @endcan
                </div>

                {{-- Leaves --}}
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800 mb-3">Leave</h3>
                    <table class="w-full text-sm mb-4">
                        <thead class="text-xs uppercase text-gray-500 text-left">
                            <tr><th class="py-2">Type</th><th class="py-2">Dates</th><th class="py-2">Status</th><th></th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($staff->leaves as $l)
                                <tr>
                                    <td class="py-2 capitalize">{{ $l->type }}</td>
                                    <td class="py-2 text-gray-500">{{ $l->start_date->format('d M') }} – {{ $l->end_date->format('d M') }} ({{ $l->days() }}d)</td>
                                    <td class="py-2">
                                        @php($c = ['approved'=>'bg-emerald-100 text-emerald-800','rejected'=>'bg-red-100 text-red-800','pending'=>'bg-amber-100 text-amber-800'][$l->status])
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $c }}">{{ ucfirst($l->status) }}</span>
                                    </td>
                                    <td class="py-2 text-right whitespace-nowrap">
                                        @can('staff.manage')
                                            @if ($l->status === 'pending')
                                                <form action="{{ route('staff.leaves.approve', [$staff, $l]) }}" method="POST" class="inline">@csrf<button class="text-emerald-600 hover:underline text-xs">✓</button></form>
                                                <form action="{{ route('staff.leaves.reject', [$staff, $l]) }}" method="POST" class="inline">@csrf<button class="text-red-600 hover:underline text-xs ml-1">✕</button></form>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-2"><x-empty-state icon="calendar" title="No leave records" size="sm" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    @can('staff.manage')
                        <form action="{{ route('staff.leaves.store', $staff) }}" method="POST" class="border-t pt-4 grid grid-cols-2 gap-2">
                            @csrf
                            <select name="type" class="border-gray-300 rounded-lg text-sm">
                                @foreach (\App\Modules\Staff\Models\StaffLeave::TYPES as $t)
                                    <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                                @endforeach
                            </select>
                            <span></span>
                            <input type="date" name="start_date" value="{{ now()->format('Y-m-d') }}" required class="border-gray-300 rounded-lg text-sm" />
                            <input type="date" name="end_date" value="{{ now()->format('Y-m-d') }}" required class="border-gray-300 rounded-lg text-sm" />
                            <div class="col-span-2"><x-primary-button>Add leave</x-primary-button></div>
                            @error('end_date') <p class="col-span-2 text-xs text-red-600">{{ $message }}</p> @enderror
                        </form>
                    @endcan
                </div>
            </div>
        </div>
</x-app-layout>
