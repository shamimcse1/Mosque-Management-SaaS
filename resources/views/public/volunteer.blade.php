@extends('public.layout')

@section('title', 'Volunteer')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Become a Volunteer</h1>
        <p class="mt-1 text-sm text-gray-500">Give your time to {{ $tenant?->name }}. Tell us how you'd like to help.</p>
    </section>

    <div class="bg-white rounded-xl shadow-sm p-6 sm:p-8 max-w-2xl">
        <form method="POST" action="{{ route('public.volunteer.submit') }}" class="space-y-4">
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
                    <input name="phone" value="{{ old('phone') }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                    @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Area of interest</label>
                    <input name="area" value="{{ old('area') }}" placeholder="e.g. Events, teaching, cleaning" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Tell us about yourself</label>
                    <textarea name="message" rows="3" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">{{ old('message') }}</textarea>
                </div>
            </div>
            <button class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Sign up</button>
        </form>
    </div>
@endsection
