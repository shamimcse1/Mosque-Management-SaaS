<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Janazah Guide') }}</h2>
            <div class="flex items-center gap-3">
                @feature('website.public')
                    @if (app('tenant.context')->get()?->showsSection('janazah_guide'))
                        <a href="{{ route('public.janazah_guide') }}" target="_blank" class="text-sm text-emerald-700 hover:underline">View public page ↗</a>
                    @endif
                @endfeature
                <a href="{{ route('janazah.index') }}" class="inline-flex items-center gap-1 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 whitespace-nowrap">&larr; Back to Records</a>
            </div>
        </div>
    </x-slot>

    <div x-data="{ lang: 'both' }" class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
        <div class="flex justify-end">
            <x-lang-toggle />
        </div>

        <x-guide-disclaimer />

        <div class="grid gap-4 md:grid-cols-2">
            @foreach (config('janazah_guide.steps') as $step)
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-sm font-semibold text-gray-900" x-show="lang !== 'bn'">{{ $step['title'] }}</h3>
                    <p class="text-xs font-medium text-gray-500" x-show="lang !== 'en'" lang="bn">{{ $step['title_bn'] }}</p>
                    <ul class="mt-3 space-y-3 text-sm text-gray-600">
                        @foreach ($step['items'] as [$en, $bn])
                            <li class="flex gap-2">
                                <svg class="mt-0.5 h-4 w-4 flex-none text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                <span>
                                    <span x-show="lang !== 'bn'">{!! $en !!}</span>
                                    <span class="block text-gray-500" :class="lang === 'both' ? 'mt-0.5' : ''" x-show="lang !== 'en'" lang="bn">{!! $bn !!}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
