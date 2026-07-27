<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-gray-900">{{ __('Education') }}</h2></x-slot>
    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            <div class="flex items-center justify-between">
                @include('education._tabs', ['tab' => 'classes'])
                @can('education.manage')
                    <a href="{{ route('education.classes.create') }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">+ Class</a>
                @endcan
            </div>
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr><th class="px-6 py-3">Class</th><th class="px-6 py-3">Teacher</th><th class="px-6 py-3">Schedule</th><th class="px-6 py-3">Students</th><th class="px-6 py-3 text-right">Monthly Fee</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($classes as $class)
                            <tr class="hover:bg-gray-50 cursor-pointer" onclick="window.location='{{ route('education.classes.show', $class) }}'">
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $class->name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $class->teacher?->name ?? '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $class->schedule ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $class->students_count }}</td>
                                <td class="px-6 py-3 text-right">@money($class->monthly_fee)</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-4">
                                <x-empty-state icon="academic" title="No classes yet"
                                    description="Create a class to enroll students and record attendance and exams."
                                    :action="route('education.classes.create')" action-label="Add Class"
                                    :can="auth()->user()->can('education.manage')" />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-4">{{ $classes->links() }}</div>
            </div>
        </div>
</x-app-layout>
