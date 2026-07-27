<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-gray-900">{{ __('Families') }}</h1>
            <a href="{{ route('members.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">← Members</a>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8">
        <div class="mx-auto max-w-4xl space-y-4">
            @if (session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif

            @can('members.manage')
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-gray-800">New family / household</h3>
                    <form method="POST" action="{{ route('members.families.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                        @csrf
                        <input name="name" placeholder="Family name" required class="rounded-lg border-gray-200 text-sm" />
                        <input name="head_name" placeholder="Head of family" class="rounded-lg border-gray-200 text-sm" />
                        <input name="phone" placeholder="Phone" class="rounded-lg border-gray-200 text-sm" />
                        <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Add</button>
                        @error('name')<p class="col-span-4 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </form>
                </div>
            @endcan

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400"><th class="px-6 py-3">Family</th><th class="px-6 py-3">Head</th><th class="px-6 py-3">Phone</th><th class="px-6 py-3">Members</th><th class="px-6 py-3"></th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($families as $family)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-6 py-3.5 font-medium text-gray-900">{{ $family->name }}</td>
                                <td class="px-6 py-3.5 text-gray-600">{{ $family->head_name ?: '—' }}</td>
                                <td class="px-6 py-3.5 text-gray-600">{{ $family->phone ?: '—' }}</td>
                                <td class="px-6 py-3.5 text-gray-600">{{ $family->members_count }}</td>
                                <td class="px-6 py-3.5 text-right">
                                    @can('members.manage')
                                        <form action="{{ route('members.families.destroy', $family) }}" method="POST" class="inline" onsubmit="return confirm('Remove family?')">@csrf @method('DELETE')<button class="text-rose-600 hover:underline">Delete</button></form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-4">
                                <x-empty-state icon="members" title="No families yet"
                                    description="Create a family above to group members into households." />
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-100 p-4">{{ $families->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
