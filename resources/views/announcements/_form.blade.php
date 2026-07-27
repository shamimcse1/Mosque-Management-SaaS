@csrf
<div class="space-y-6">
    <div>
        <x-input-label for="title" value="Title" />
        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $announcement->title)" required autofocus />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div>
            <x-input-label for="type" value="Type" />
            <select id="type" name="type" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
                @foreach (\App\Modules\Announcement\Models\Announcement::TYPES as $t)
                    <option value="{{ $t }}" @selected(old('type', $announcement->type) === $t)>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div>
        <x-input-label for="body" value="Message" />
        <textarea id="body" name="body" rows="5" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm" required>{{ old('body', $announcement->body) }}</textarea>
        <x-input-error :messages="$errors->get('body')" class="mt-2" />
    </div>

    @unless ($announcement->exists)
        <div class="border-t pt-4 space-y-2">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published')) class="rounded border-gray-300 text-emerald-600" />
                Publish immediately
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 ms-6">
                <input type="checkbox" name="notify" value="1" @checked(old('notify')) class="rounded border-gray-300 text-emerald-600" />
                Notify members (in-app + email)
            </label>
        </div>
    @endunless
</div>

<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('announcements.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
