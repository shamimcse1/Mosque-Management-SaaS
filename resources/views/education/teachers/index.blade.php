<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-gray-900">{{ __('Education') }}</h2></x-slot>
    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            <div class="flex items-center justify-between">
                @include('education._tabs', ['tab' => 'teachers'])
                @can('education.manage')
                    <a href="{{ route('education.teachers.create') }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">+ Teacher</a>
                @endcan
            </div>
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr><th class="px-6 py-3">Name</th><th class="px-6 py-3">Specialization</th><th class="px-6 py-3">Phone</th><th class="px-6 py-3">Classes</th><th class="px-6 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($teachers as $teacher)
                            <tr>
                                <td class="px-6 py-3 font-medium text-gray-900">{{ $teacher->name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $teacher->specialization ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $teacher->phone ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $teacher->classes_count }}</td>
                                <td class="px-6 py-3 text-right space-x-3">
                                    @can('education.manage')
                                        <a href="{{ route('education.teachers.edit', $teacher) }}" class="text-emerald-700 hover:underline">Edit</a>
                                        <form action="{{ route('education.teachers.destroy', $teacher) }}" method="POST" class="inline" onsubmit="return confirm('Remove?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Delete</button></form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-4">
                                <x-empty-state icon="academic" title="No teachers yet"
                                    description="Add teachers to assign them to classes and manage the madrasah."
                                    :action="route('education.teachers.create')" action-label="Add Teacher"
                                    :can="auth()->user()->can('education.manage')" />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-4">{{ $teachers->links() }}</div>
            </div>
        </div>
</x-app-layout>
