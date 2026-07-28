<x-platform-layout title="Notifications">
    <x-slot name="actions">
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('platform.notifications.read_all') }}">
                @csrf
                <button class="text-sm text-emerald-600 hover:underline">{{ __('Mark all read') }}</button>
            </form>
        @endif
    </x-slot>

    <div class="max-w-3xl space-y-6">
        {{-- Email preference --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <form method="POST" action="{{ route('platform.notifications.prefs') }}" class="flex flex-wrap items-center gap-3">
                @csrf @method('PUT')
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="email" value="1" @checked(auth()->user()->wantsEmail())
                           onchange="this.form.submit()" class="rounded border-slate-300 text-emerald-600" />
                    {{ __('Also email me notifications') }}
                </label>
                <span class="text-xs text-slate-400">{{ __('(in-app notifications are always on)') }}</span>
            </form>
        </div>

        <div class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            @forelse ($notifications as $note)
                @php($read = $note->read_at !== null)
                <form method="POST" action="{{ route('platform.notifications.read', $note->id) }}">
                    @csrf
                    <button type="submit" class="flex w-full items-start gap-3 px-6 py-4 text-left hover:bg-slate-50 {{ $read ? '' : 'bg-emerald-50/40' }}">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $read ? 'bg-transparent' : 'bg-emerald-500' }}"></span>
                        <span class="flex-1">
                            <span class="block text-sm text-slate-900">{{ $note->data['message'] ?? ucfirst(str_replace('.', ' ', $note->data['type'] ?? 'Notification')) }}</span>
                            <span class="mt-0.5 block text-xs text-slate-400">{{ $note->created_at->diffForHumans() }}</span>
                        </span>
                    </button>
                </form>
            @empty
                <div class="px-6 py-10 text-center text-sm text-slate-500">{{ __('No notifications yet.') }}</div>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </div>
</x-platform-layout>
