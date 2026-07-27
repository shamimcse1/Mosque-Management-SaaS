@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div class="sm:col-span-2">
        <x-input-label for="name" :value="__('Full name')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                      :value="old('name', $member->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="phone" :value="__('Phone')" />
        <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full"
                      :value="old('phone', $member->phone)" />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Email')" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full"
                      :value="old('email', $member->email)" />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="membership_no" :value="__('Membership #')" />
        <x-text-input id="membership_no" name="membership_no" type="text" class="mt-1 block w-full"
                      :value="old('membership_no', $member->membership_no)" />
        <x-input-error :messages="$errors->get('membership_no')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="joined_at" :value="__('Joined on')" />
        <x-text-input id="joined_at" name="joined_at" type="date" class="mt-1 block w-full"
                      :value="old('joined_at', optional($member->joined_at)->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('joined_at')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="status" :value="__('Status')" />
        <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            @foreach (\App\Modules\Member\Models\Member::statuses() as $status)
                <option value="{{ $status }}" @selected(old('status', $member->status) === $status)>
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="family_id" :value="__('Family')" />
        <select id="family_id" name="family_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">
            <option value="">— None —</option>
            @foreach (($families ?? collect()) as $family)
                <option value="{{ $family->id }}" @selected(old('family_id', $member->family_id) == $family->id)>{{ $family->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('family_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="volunteer_role" :value="__('Volunteer role (if any)')" />
        <x-text-input id="volunteer_role" name="volunteer_role" type="text" class="mt-1 block w-full"
                      :value="old('volunteer_role', $member->volunteer_role)" placeholder="e.g. Event helper" />
        <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_volunteer" value="1" @checked(old('is_volunteer', $member->is_volunteer))
                   class="rounded border-gray-300 text-emerald-600" />
            This member is a volunteer
        </label>
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="address" :value="__('Address')" />
        <textarea id="address" name="address" rows="3"
                  class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm">{{ old('address', $member->address) }}</textarea>
        <x-input-error :messages="$errors->get('address')" class="mt-2" />
    </div>
</div>

<div class="flex items-center gap-4 mt-6">
    <x-primary-button>{{ __('Save') }}</x-primary-button>
    <a href="{{ route('members.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
