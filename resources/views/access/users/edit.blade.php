<x-app-layout>
    <x-slot name="header"><h1 class="text-lg font-semibold text-gray-900">{{ __('Edit User') }}</h1></x-slot>
    <div class="px-4 py-6 sm:px-8 sm:py-8"><div class="mx-auto max-w-2xl"><div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('access.users.update', $user) }}">@method('PUT')@include('access.users._form')</form>
    </div></div></div>
</x-app-layout>
