<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
    @include('layouts.partials.theme')
</head>
<body class="mm-app font-sans antialiased text-gray-800">
@include('layouts.partials.loading')
<div x-data="{ open: false }" class="min-h-screen bg-gray-50 lg:flex">

    {{-- Sidebar (default position set in CSS so it never flashes before Alpine boots) --}}
    {{-- Desktop: sticky, full-viewport, self-scrolling — always visible on every
         page regardless of content height. Mobile: unchanged slide-in drawer. --}}
    <aside
           class="fixed inset-y-0 left-0 z-40 w-64 shrink-0 -translate-x-full transform border-r border-gray-200 bg-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
           :class="{ 'translate-x-0': open }">
        <div class="flex h-full flex-col">
            {{-- Brand --}}
            <div class="flex items-center gap-2.5 px-5 py-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white font-bold">
                    {{ strtoupper(substr(app('tenant.context')->get()?->name ?? 'M', 0, 1)) }}
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="truncate text-sm font-semibold text-gray-900">{{ app('tenant.context')->get()?->name ?? config('app.name') }}</div>
                    <div class="text-[11px] uppercase tracking-wider text-emerald-600/80">Workspace</div>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto px-3 pb-4">
                @include('layouts.navigation')
            </div>
        </div>
    </aside>

    {{-- Backdrop (mobile) --}}
    <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-gray-900/40 lg:hidden"></div>

    {{-- Main --}}
    <div class="flex min-h-screen flex-1 flex-col lg:min-w-0">
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white/80 backdrop-blur">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3 sm:flex-nowrap sm:px-8">
                <button @click="open = !open" class="text-gray-500 lg:hidden">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>

                {{-- On mobile the page header drops to its own full-width row below the controls. --}}
                <div class="order-last w-full min-w-0 sm:order-none sm:w-auto sm:flex-1">
                    @isset($header){{ $header }}@endisset
                </div>

                {{-- Right-side controls: stay on the top row on both mobile & desktop. --}}
                <div class="ms-auto flex items-center gap-2 sm:ms-0">
                @include('layouts.partials.theme-toggle')
                {{-- Notifications --}}
                @php($unread = auth()->user()->unreadNotifications()->count())
                <a href="{{ route('notifications.index') }}" class="relative text-gray-400 hover:text-gray-600" title="Notifications">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                    @if ($unread > 0)
                        <span class="absolute -right-1 -top-1 rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white">{{ $unread > 9 ? '9+' : $unread }}</span>
                    @endif
                </a>

                {{-- User menu --}}
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="flex items-center gap-2 rounded-full py-1 pl-1 pr-2 text-sm hover:bg-gray-100">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 text-xs font-semibold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="hidden font-medium text-gray-700 sm:block">{{ auth()->user()->name }}</span>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('two-factor.show')">{{ __('Two-Factor Auth') }}</x-dropdown-link>
                        @can('settings.manage')
                            <x-dropdown-link :href="route('mosque-profile.edit')">{{ __('Mosque Profile') }}</x-dropdown-link>
                        @endcan
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
                </div>
            </div>
        </header>

        <main class="flex-1">
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
