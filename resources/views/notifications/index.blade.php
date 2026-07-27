<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Notifications') }}</h2>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read_all') }}">
                    @csrf
                    <button class="text-sm text-emerald-600 hover:underline">Mark all read</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
            @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            {{-- Email preference --}}
            <div class="bg-white shadow-sm rounded-lg p-4">
                <form method="POST" action="{{ route('notifications.prefs') }}" class="flex items-center gap-3">
                    @csrf @method('PUT')
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="email" value="1" @checked(auth()->user()->wantsEmail())
                               onchange="this.form.submit()" class="rounded border-gray-300 text-emerald-600" />
                        Also email me notifications
                    </label>
                    <span class="text-xs text-gray-400">(in-app notifications are always on)</span>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg divide-y divide-gray-100">
                @forelse ($notifications as $note)
                    @php($read = $note->read_at !== null)
                    <form method="POST" action="{{ route('notifications.read', $note->id) }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-6 py-4 hover:bg-gray-50 flex items-start gap-3 {{ $read ? '' : 'bg-emerald-50/40' }}">
                            <span class="mt-1 h-2 w-2 rounded-full shrink-0 {{ $read ? 'bg-transparent' : 'bg-emerald-500' }}"></span>
                            <span class="flex-1">
                                <span class="block text-sm text-gray-900">{{ $note->data['message'] ?? ucfirst(str_replace('.', ' ', $note->data['type'] ?? 'Notification')) }}</span>
                                <span class="block text-xs text-gray-400 mt-0.5">{{ $note->created_at->diffForHumans() }}</span>
                            </span>
                        </button>
                    </form>
                @empty
                    <x-empty-state icon="bell" title="You're all caught up"
                        description="New notifications about your workspace will show up here." />
                @endforelse
            </div>

            <div>{{ $notifications->links() }}</div>
        </div>
</x-app-layout>
