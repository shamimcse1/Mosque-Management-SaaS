{{-- Dark-mode toggle. mmToggleTheme() + icon-swap CSS live in partials/theme.blade.php. --}}
<button type="button" onclick="mmToggleTheme()" title="Toggle theme" aria-label="Toggle dark mode"
        class="text-gray-400 transition hover:text-gray-600">
    {{-- Sun (shown in light mode) --}}
    <svg class="mm-theme-light h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
              d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36 6.36l-1.42-1.42M6.34 6.34L4.93 4.93m12.02 0l1.42 1.42M6.34 17.66l-1.41 1.41M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
    </svg>
    {{-- Moon (shown in dark mode) --}}
    <svg class="mm-theme-dark h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
              d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
    </svg>
</button>
