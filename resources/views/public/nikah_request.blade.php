@extends('public.layout')

@section('title', 'Request a Nikah')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Request a Nikah</h1>
        <p class="mt-1 text-sm text-gray-500">Request a marriage booking at {{ $tenant?->name }}. We will confirm availability with you.</p>
    </section>

    <div class="bg-white rounded-xl shadow-sm p-6 sm:p-8 max-w-2xl">
        <form method="POST" action="{{ route('public.nikah_request.submit') }}" class="space-y-4">
            @csrf
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Your name</label>
                    <input name="name" value="{{ old('name') }}" required class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                    @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Phone</label>
                    <input name="phone" value="{{ old('phone') }}" required class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                    @error('phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Groom's name</label>
                    <input name="groom_name" value="{{ old('groom_name') }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Bride's name</label>
                    <input name="bride_name" value="{{ old('bride_name') }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Preferred date</label>
                    <input type="date" name="preferred_date" value="{{ old('preferred_date') }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                    @error('preferred_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                    @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Anything else?</label>
                    <textarea name="message" rows="3" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">{{ old('message') }}</textarea>
                </div>
            </div>
            <button class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Submit request</button>
        </form>
    </div>
@endsection
