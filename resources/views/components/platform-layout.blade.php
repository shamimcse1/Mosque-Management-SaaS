@props(['title' => null])

@php
    $nav = [
        ['route' => 'platform.dashboard',      'pattern' => 'platform.dashboard', 'label' => 'Overview',
         'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['route' => 'platform.tenants.index',  'pattern' => 'platform.tenants.*', 'label' => 'Mosques',
         'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
        ['route' => 'platform.invoices.index', 'pattern' => 'platform.invoices.*', 'label' => 'Invoices',
         'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ['route' => 'platform.coupons.index',  'pattern' => 'platform.coupons.*', 'label' => 'Coupons',
         'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Admin · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
    @include('layouts.partials.theme')
</head>
<body class="mm-app font-sans antialiased text-slate-800">
@include('layouts.partials.loading')
<div x-data="{ open: false }" class="min-h-screen bg-slate-100 lg:flex">

    {{-- Sidebar (default position in CSS so it never flashes before Alpine boots) --}}
    <aside
        class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full transform bg-slate-900 text-slate-300 transition-transform duration-200 lg:static lg:translate-x-0"
        :class="{ 'translate-x-0': open }">
        <div class="flex h-full flex-col">
            {{-- Brand --}}
            <div class="flex items-center gap-2.5 px-6 py-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 to-emerald-600 text-white font-bold">M</div>
                <div class="leading-tight">
                    <div class="text-sm font-semibold text-white">{{ config('app.name') }}</div>
                    <div class="text-[11px] uppercase tracking-wider text-emerald-400/80">Control Plane</div>
                </div>
            </div>

            {{-- Nav --}}
            <nav class="flex-1 space-y-1 px-3 py-2">
                @foreach ($nav as $item)
                    @php($active = request()->routeIs($item['pattern']))
                    <a href="{{ route($item['route']) }}"
                       class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                              {{ $active
                                    ? 'bg-slate-800 text-white shadow-sm ring-1 ring-white/5'
                                    : 'text-slate-400 hover:bg-slate-800/60 hover:text-white' }}">
                        <span class="flex h-5 w-5 items-center justify-center {{ $active ? 'text-emerald-400' : 'text-slate-500 group-hover:text-emerald-400' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $item['icon'] }}" />
                            </svg>
                        </span>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </aside>

    {{-- Backdrop (mobile) --}}
    <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

    {{-- Main --}}
    <div class="flex min-h-screen flex-1 flex-col lg:min-w-0">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/80 backdrop-blur">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-4 sm:flex-nowrap sm:px-8">
                <button @click="open = !open" class="text-slate-500 lg:hidden">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-lg font-semibold text-slate-900">{{ $title }}</h1>
                </div>
                @isset($actions)
                    <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                @endisset

                {{-- Right-side controls: theme, notifications, then the signed-in admin. --}}
                <div class="ms-auto flex items-center gap-2 sm:ms-0">
                    <div class="text-slate-400 hover:text-slate-600">@include('layouts.partials.theme-toggle')</div>

                    {{-- Notifications --}}
                    @php($unread = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('platform.notifications.index') }}" class="relative text-slate-400 hover:text-slate-600" title="Notifications">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                        @if ($unread > 0)
                            <span class="absolute -right-1 -top-1 rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white">{{ $unread > 9 ? '9+' : $unread }}</span>
                        @endif
                    </a>

                    {{-- User menu --}}
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="flex items-center gap-2 rounded-full py-1 pl-1 pr-2 text-sm hover:bg-gray-100">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-emerald-400 to-emerald-600 text-xs font-semibold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                                <span class="hidden text-start leading-tight sm:block">
                                    <span class="block font-medium text-slate-700">{{ auth()->user()->name }}</span>
                                    <span class="block text-[11px] text-slate-400">Super Admin</span>
                                </span>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="route('platform.profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                            <x-dropdown-link :href="route('platform.notifications.index')">{{ __('Notifications') }}</x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-8 sm:py-8">
            @if (session('status'))
                <div class="mb-6 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    {{ session('status') }}
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
