<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Announcements') }}</h2>
            @can('announcements.manage')
                <a href="{{ route('announcements.create') }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 whitespace-nowrap">+ New</a>
            @endcan
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>@endif

            <div class="space-y-3">
                @forelse ($announcements as $a)
                    @php($badge = ['emergency'=>'bg-red-100 text-red-800','friday'=>'bg-emerald-100 text-emerald-800','general'=>'bg-gray-100 text-gray-600'][$a->type])
                    <div class="bg-white shadow-sm rounded-lg p-5">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-semibold text-gray-900">{{ $a->title }}</h3>
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs {{ $badge }}">{{ ucfirst($a->type) }}</span>
                                    @if ($a->is_published)
                                        <span class="text-xs text-emerald-600">● Published</span>
                                    @else
                                        <span class="text-xs text-gray-400">○ Draft</span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $a->body }}</p>
                                <p class="text-xs text-gray-400 mt-2">{{ $a->published_at ? 'Published '.$a->published_at->diffForHumans() : 'Created '.$a->created_at->diffForHumans() }}</p>
                            </div>
                            @can('announcements.manage')
                                <div class="flex flex-col items-end gap-1 text-xs shrink-0 ml-4">
                                    @if (! $a->is_published)
                                        <form action="{{ route('announcements.publish', $a) }}" method="POST">@csrf<input type="hidden" name="notify" value="1"><button class="text-emerald-700 hover:underline">Publish &amp; notify</button></form>
                                    @else
                                        <form action="{{ route('announcements.unpublish', $a) }}" method="POST">@csrf<button class="text-amber-600 hover:underline">Unpublish</button></form>
                                    @endif
                                    <a href="{{ route('announcements.edit', $a) }}" class="text-emerald-700 hover:underline">Edit</a>
                                    <form action="{{ route('announcements.destroy', $a) }}" method="POST" onsubmit="return confirm('Remove?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Delete</button></form>
                                </div>
                            @endcan
                        </div>
                    </div>
                @empty
                    <div class="bg-white shadow-sm rounded-lg">
                        <x-empty-state icon="megaphone" title="No announcements yet"
                            description="Publish your first announcement to reach members via the app and email."
                            :action="route('announcements.create')" action-label="New Announcement"
                            :can="auth()->user()->can('announcements.manage')" />
                    </div>
                @endforelse
            </div>

            <div>{{ $announcements->links() }}</div>
        </div>
</x-app-layout>
