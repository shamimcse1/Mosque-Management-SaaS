<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ $class->name }}</h2>
            <div class="flex items-center gap-3">
                @can('education.manage')<a href="{{ route('education.classes.edit', $class) }}" class="text-sm text-emerald-700 hover:underline">Edit</a>@endcan
                <a href="{{ route('education.classes.index') }}" class="text-sm text-gray-600 hover:underline">← Back</a>
            </div>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div><dt class="text-gray-500">Teacher</dt><dd class="font-medium">{{ $class->teacher?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Schedule</dt><dd class="font-medium">{{ $class->schedule ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Monthly Fee</dt><dd class="font-medium">@money($class->monthly_fee)</dd></div>
                <div><dt class="text-gray-500">Students</dt><dd class="font-medium">{{ $class->students->count() }}</dd></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                {{-- Roster --}}
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800 mb-3 text-sm">Students</h3>
                    <ul class="divide-y divide-gray-100 text-sm">
                        @forelse ($class->students as $student)
                            <li class="py-2 flex justify-between">
                                <a href="{{ route('education.students.show', $student) }}" class="text-gray-900 hover:underline">{{ $student->name }}</a>
                                <span class="text-xs text-gray-400 capitalize">{{ $student->status }}</span>
                            </li>
                        @empty
                            <li class="py-2"><x-empty-state icon="academic" title="No students in this class" size="sm" /></li>
                        @endforelse
                    </ul>
                </div>

                {{-- Exams --}}
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800 mb-3 text-sm">Exams</h3>
                    <table class="w-full text-sm mb-4">
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($class->exams as $exam)
                                <tr>
                                    <td class="py-2">{{ $exam->name }} <span class="text-xs text-gray-400">/{{ $exam->total_marks }}</span></td>
                                    <td class="py-2 text-gray-500 text-xs">{{ optional($exam->held_on)->format('d M Y') }}</td>
                                    <td class="py-2 text-right">
                                        @can('education.manage')
                                            <a href="{{ route('education.results.edit', $exam) }}" class="text-emerald-700 hover:underline text-xs">Enter results</a>
                                            <form action="{{ route('education.exams.destroy', [$class, $exam]) }}" method="POST" class="inline ml-2" onsubmit="return confirm('Remove exam?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline text-xs">✕</button></form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-2"><x-empty-state icon="clipboard" title="No exams yet" size="sm" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    @can('education.manage')
                        <form action="{{ route('education.exams.store', $class) }}" method="POST" class="border-t pt-4 grid grid-cols-3 gap-2 items-end">
                            @csrf
                            <input name="name" placeholder="Exam name" required class="border-gray-300 rounded-lg text-sm" />
                            <input name="held_on" type="date" class="border-gray-300 rounded-lg text-sm" />
                            <input name="total_marks" type="number" min="1" value="100" required class="border-gray-300 rounded-lg text-sm" />
                            <div class="col-span-3"><x-primary-button>Add exam</x-primary-button></div>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
</x-app-layout>
