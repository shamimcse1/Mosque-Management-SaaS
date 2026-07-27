<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-gray-900">{{ __('Edit Teacher') }}</h2></x-slot>
    <div class="max-w-4xl px-4 py-6 sm:px-8 sm:py-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        <form method="POST" action="{{ route('education.teachers.update', $teacher) }}">@method('PUT')@include('education.teachers._form')</form>
    </div></div></x-app-layout>
