<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-gray-900">{{ __('Website Enquiries') }}</h2>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        {{-- Type filter --}}
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('website.messages.index') }}"
               class="rounded-full px-3 py-1 font-medium {{ $type === '' ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50' }}">All</a>
            @foreach ($types as $key => $label)
                <a href="{{ route('website.messages.index', ['type' => $key]) }}"
                   class="rounded-full px-3 py-1 font-medium {{ $type === $key ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50' }}">{{ $label }}</a>
            @endforeach
            @if ($unread > 0)
                <span class="ms-auto text-xs text-gray-500">{{ $unread }} unread</span>
            @endif
        </div>

        <div class="space-y-3">
            @forelse ($submissions as $s)
                <div class="rounded-xl border bg-white p-5 shadow-sm {{ $s->is_read ? 'border-gray-200' : 'border-emerald-200 ring-1 ring-emerald-100' }}">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium capitalize text-gray-600">{{ $s->typeLabel() }}</span>
                                <span class="font-semibold text-gray-900">{{ $s->name ?: $s->email ?: 'Anonymous' }}</span>
                                @unless ($s->is_read)<span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>@endunless
                            </div>
                            <div class="mt-1 text-xs text-gray-500">
                                {{ $s->created_at->format('d M Y, g:i A') }}
                                @if ($s->email) · {{ $s->email }}@endif
                                @if ($s->phone) · {{ $s->phone }}@endif
                            </div>

                            @if ($s->data && array_filter($s->data))
                                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600">
                                    @foreach ($s->data as $k => $v)
                                        @if ($v)<span><span class="text-gray-400">{{ ucwords(str_replace('_', ' ', $k)) }}:</span> {{ $v }}</span>@endif
                                    @endforeach
                                </div>
                            @endif

                            @if ($s->message)
                                <p class="mt-2 text-sm leading-relaxed text-gray-700 whitespace-pre-line">{{ $s->message }}</p>
                            @endif
                        </div>

                        <div class="flex shrink-0 items-center gap-3">
                            <form method="POST" action="{{ route('website.messages.read', $s) }}">@csrf
                                <button class="text-xs font-medium text-gray-500 hover:text-gray-800">{{ $s->is_read ? 'Mark unread' : 'Mark read' }}</button>
                            </form>
                            <form method="POST" action="{{ route('website.messages.destroy', $s) }}" onsubmit="return confirm('Delete this message?')">@csrf @method('DELETE')
                                <button class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <x-empty-state icon="inbox" title="No enquiries yet"
                    description="Messages sent from your public website — contact, nikah requests, volunteers, newsletter — will appear here." />
            @endforelse
        </div>

        <div>{{ $submissions->links() }}</div>
    </div>
</x-app-layout>
