<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-gray-900">{{ __('Education') }}</h2></x-slot>
    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            <div class="flex items-center justify-between">
                @include('education._tabs', ['tab' => 'students'])
                @can('education.manage')
                    <a href="{{ route('education.students.create') }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">+ Student</a>
                @endcan
            </div>
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <form method="GET" class="p-4 border-b flex gap-3">
                    <input name="q" value="{{ request('q') }}" placeholder="Search name…" class="w-full sm:w-64 border-gray-300 rounded-lg shadow-sm text-sm" />
                    <select name="class" class="border-gray-300 rounded-lg shadow-sm text-sm" onchange="this.form.submit()">
                        <option value="">All classes</option>
                        @foreach ($classes as $c)<option value="{{ $c->id }}" @selected(request('class') == $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </form>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr><th class="px-6 py-3">Name</th><th class="px-6 py-3">Guardian</th><th class="px-6 py-3">Class</th><th class="px-6 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($students as $student)
                            <tr class="hover:bg-gray-50 cursor-pointer" onclick="window.location='{{ route('education.students.show', $student) }}'">
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $student->name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $student->guardian_name ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $student->educationClass?->name ?? '—' }}</td>
                                <td class="px-6 py-3"><span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $student->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">{{ ucfirst($student->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-4">
                                @if (request()->filled('q') || request()->filled('class'))
                                    <x-empty-state icon="inbox" title="No students match your filters"
                                        description="Try a different name or class, or clear the filters."
                                        :action="route('education.students.index')" action-label="Clear filters" action-icon="reset" />
                                @else
                                <x-empty-state icon="academic" title="No students yet"
                                    description="Enroll your first student to track classes, attendance, and results."
                                    :action="route('education.students.create')" action-label="Add Student"
                                    :can="auth()->user()->can('education.manage')" />
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-4">{{ $students->links() }}</div>
            </div>
        </div>
</x-app-layout>
