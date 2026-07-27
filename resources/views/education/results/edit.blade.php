<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ $exam->name }} — {{ $exam->educationClass->name }}</h2>
            <a href="{{ route('education.classes.show', $exam->education_class_id) }}" class="text-sm text-gray-600 hover:underline">← Back to class</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-lg p-6">
                <p class="text-sm text-gray-500 mb-4">Enter marks out of <span class="font-semibold">{{ $exam->total_marks }}</span>. Grades are computed automatically. Leave blank to skip.</p>
                <form method="POST" action="{{ route('education.results.store', $exam) }}">
                    @csrf @method('PUT')
                    <table class="w-full text-sm">
                        <thead class="text-xs uppercase text-gray-500 text-left border-b">
                            <tr><th class="py-2">Student</th><th class="py-2 w-40">Marks</th><th class="py-2 text-right">Current grade</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($students as $student)
                                @php($res = $existing[$student->id] ?? null)
                                <tr>
                                    <td class="py-2 font-medium text-gray-900">{{ $student->name }}</td>
                                    <td class="py-2">
                                        <input type="number" step="0.01" min="0" max="{{ $exam->total_marks }}"
                                               name="marks[{{ $student->id }}]"
                                               value="{{ $res ? rtrim(rtrim((string) $res->marks_obtained, '0'), '.') : '' }}"
                                               class="w-32 border-gray-300 rounded-lg text-sm" />
                                    </td>
                                    <td class="py-2 text-right font-semibold text-gray-600">{{ $res->grade ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-2"><x-empty-state icon="academic" title="No students in this class" size="sm" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    @error('marks.*') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                    @if ($students->isNotEmpty())
                        <div class="mt-6"><x-primary-button>Save results</x-primary-button></div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
