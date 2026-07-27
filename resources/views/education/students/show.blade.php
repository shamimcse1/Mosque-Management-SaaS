<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ $student->name }}</h2>
            <div class="flex items-center gap-3">
                @can('education.manage')<a href="{{ route('education.students.edit', $student) }}" class="text-sm text-emerald-700 hover:underline">Edit</a>@endcan
                <a href="{{ route('education.students.index') }}" class="text-sm text-gray-600 hover:underline">← Back</a>
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div><dt class="text-gray-500">Guardian</dt><dd class="font-medium">{{ $student->guardian_name ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Phone</dt><dd class="font-medium">{{ $student->phone ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Class</dt><dd class="font-medium">{{ $student->educationClass?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Status</dt><dd class="font-medium capitalize">{{ $student->status }}</dd></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                {{-- Fees --}}
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800 mb-3 text-sm">Fee Payments</h3>
                    <table class="w-full text-sm mb-4">
                        <thead class="text-xs uppercase text-gray-500 text-left"><tr><th class="py-2">Month</th><th class="py-2 text-right">Amount</th><th class="py-2">Paid</th><th></th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($student->fees as $fee)
                                <tr>
                                    <td class="py-2">{{ $fee->period }}</td>
                                    <td class="py-2 text-right">@money($fee->amount)</td>
                                    <td class="py-2 text-gray-500">{{ $fee->paid_at->format('d M Y') }}</td>
                                    <td class="py-2 text-right">@can('education.manage')<form action="{{ route('education.fees.destroy', [$student, $fee]) }}" method="POST" onsubmit="return confirm('Remove?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline text-xs">✕</button></form>@endcan</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-2"><x-empty-state icon="cash" title="No fee records" size="sm" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    @can('education.manage')
                        <form action="{{ route('education.fees.store', $student) }}" method="POST" class="border-t pt-4 grid grid-cols-2 gap-2">
                            @csrf
                            <input type="month" name="period" required class="border-gray-300 rounded-lg text-sm" />
                            <input type="number" name="amount" step="0.01" min="0.01" placeholder="Amount"
                                   value="{{ $student->educationClass?->monthly_fee }}" required class="border-gray-300 rounded-lg text-sm" />
                            <select name="method" class="border-gray-300 rounded-lg text-sm"><option value="cash">Cash</option><option value="bank">Bank</option></select>
                            <input type="date" name="paid_at" value="{{ now()->format('Y-m-d') }}" required class="border-gray-300 rounded-lg text-sm" />
                            <div class="col-span-2"><x-primary-button>Record fee</x-primary-button></div>
                            @error('period') <p class="col-span-2 text-xs text-red-600">{{ $message }}</p> @enderror
                        </form>
                    @endcan
                </div>

                {{-- Results --}}
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800 mb-3 text-sm">Exam Results</h3>
                    <table class="w-full text-sm">
                        <thead class="text-xs uppercase text-gray-500 text-left"><tr><th class="py-2">Exam</th><th class="py-2 text-right">Marks</th><th class="py-2 text-right">Grade</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($student->results as $result)
                                <tr>
                                    <td class="py-2">{{ $result->exam->name }}</td>
                                    <td class="py-2 text-right">{{ rtrim(rtrim((string) $result->marks_obtained, '0'), '.') }} / {{ $result->exam->total_marks }}</td>
                                    <td class="py-2 text-right font-semibold">{{ $result->grade }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-2"><x-empty-state icon="clipboard" title="No results yet" size="sm" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
</x-app-layout>
