{{-- Dark mode: no-flash init + toggle fn + a single scoped theme layer that recolors
     the neutral utility vocabulary the app uses. Placed in <head> so it applies before paint.
     Plain <style>/<script> (unlayered) so it reliably outranks Tailwind's layered utilities. --}}
<script>
    (function () {
        try {
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    })();
    function mmToggleTheme() {
        var dark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
    }
</script>
<style>
    /* Theme-toggle icon swap (sun in light, moon in dark). */
    .mm-theme-dark { display: none; }
    .dark .mm-theme-dark { display: block; }
    .dark .mm-theme-light { display: none; }

    /* ---- Surfaces ---- */
    .dark .bg-white { background-color: #171a20 !important; }
    .dark .bg-white\/80 { background-color: rgba(23,26,32,.82) !important; }
    .dark .bg-gray-50 { background-color: #0e1013 !important; }
    .dark .bg-gray-50\/60 { background-color: rgba(20,23,29,.6) !important; }
    .dark .bg-gray-50\/70 { background-color: rgba(20,23,29,.7) !important; }
    .dark .bg-gray-100 { background-color: #1e2128 !important; }
    .dark .bg-gray-200 { background-color: #2a2f39 !important; }
    .dark .hover\:bg-gray-50:hover { background-color: #1f232b !important; }
    .dark .hover\:bg-gray-100:hover { background-color: #242832 !important; }
    /* Platform (slate) surfaces */
    .dark .bg-slate-100 { background-color: #0e1013 !important; }
    .dark .bg-slate-50 { background-color: #1e2128 !important; }
    /* slate-900/800 sidebar chrome is already dark — left as-is */

    /* ---- Text ---- */
    .dark .text-gray-900 { color: #e7e9ee !important; }
    .dark .text-gray-800 { color: #d7dae1 !important; }
    .dark .text-gray-700 { color: #c4c9d2 !important; }
    .dark .text-gray-600 { color: #a7adb8 !important; }
    .dark .text-gray-500 { color: #888f9b !important; }
    .dark .text-gray-400 { color: #6a7180 !important; }
    .dark .text-gray-300 { color: #565d69 !important; }
    .dark .text-slate-900 { color: #e7e9ee !important; }
    .dark .text-slate-800 { color: #d7dae1 !important; }
    .dark .text-slate-700 { color: #c4c9d2 !important; }
    .dark .text-slate-600 { color: #a7adb8 !important; }
    .dark .text-slate-500 { color: #888f9b !important; }
    .dark .text-slate-400 { color: #6a7180 !important; }
    /* text-slate-300 is sidebar text on the always-dark slate chrome — left as-is */

    /* ---- Borders / dividers ---- */
    .dark .border-gray-100 { border-color: #23272f !important; }
    .dark .border-gray-200 { border-color: #272c35 !important; }
    .dark .border-gray-300 { border-color: #333a45 !important; }
    .dark .border-slate-200 { border-color: #272c35 !important; }
    .dark .border-slate-100, .dark .border-slate-50 { border-color: #23272f !important; }
    .dark .border-b, .dark .border-t, .dark .border-r, .dark .border-l, .dark .border { border-color: #272c35; }
    .dark .divide-gray-100 > :not([hidden]) ~ :not([hidden]) { border-color: #23272f !important; }
    .dark .divide-gray-200 > :not([hidden]) ~ :not([hidden]) { border-color: #272c35 !important; }
    .dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]) { border-color: #23272f !important; }
    .dark .bg-slate-200 { background-color: #2a2f39 !important; }
    .dark .ring-gray-100 { --tw-ring-color: #2a2f39 !important; }
    .dark .ring-gray-200 { --tw-ring-color: #313742 !important; }

    /* Card definition: hairline + shadow so surfaces separate from the page. */
    .dark .shadow-sm, .dark .shadow { box-shadow: 0 0 0 1px rgba(255,255,255,.05), 0 1px 3px rgba(0,0,0,.45) !important; }

    /* ---- Form fields ---- */
    .dark .mm-app input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file]):not([type=color]),
    .dark .mm-app select,
    .dark .mm-app textarea {
        background-color: #10131a !important;
        color: #e7e9ee !important;
        border-color: #333a45 !important;
    }
    .dark .mm-app input::placeholder,
    .dark .mm-app textarea::placeholder { color: #6a7180 !important; }
    .dark .mm-app select option { background-color: #171a20; color: #e7e9ee; }

    /* ---- Emerald accents (brighten for dark) ---- */
    .dark .text-emerald-600, .dark .text-emerald-700 { color: #34d399 !important; }
    .dark .bg-emerald-50 { background-color: rgba(16,185,129,.12) !important; }
    .dark .bg-emerald-50\/40 { background-color: rgba(16,185,129,.08) !important; }
    .dark .border-emerald-200 { border-color: rgba(16,185,129,.30) !important; }

    /* ---- Status badges & tinted alerts ---- */
    .dark .bg-emerald-100 { background-color: rgba(16,185,129,.16) !important; }
    .dark .text-emerald-800 { color: #6ee7b7 !important; }
    .dark .bg-amber-50 { background-color: rgba(245,158,11,.12) !important; }
    .dark .bg-amber-100 { background-color: rgba(245,158,11,.16) !important; }
    .dark .text-amber-700, .dark .text-amber-800 { color: #fcd34d !important; }
    .dark .bg-amber-600 { color: #fff; }
    .dark .bg-rose-50 { background-color: rgba(244,63,94,.12) !important; }
    .dark .bg-rose-100 { background-color: rgba(244,63,94,.16) !important; }
    .dark .text-rose-700, .dark .text-rose-800 { color: #fda4af !important; }
    .dark .bg-red-100 { background-color: rgba(239,68,68,.16) !important; }
    .dark .text-red-800 { color: #fca5a5 !important; }
    .dark .bg-indigo-50 { background-color: rgba(99,102,241,.14) !important; }
    .dark .bg-indigo-100 { background-color: rgba(99,102,241,.18) !important; }
    .dark .text-indigo-800 { color: #a5b4fc !important; }

    /* ---- Shimmer loader in dark ---- */
    .dark #mm-loading { background: #0e1013 !important; }
    .dark .mm-sk { background: #1e2128 !important; }
    .dark .mm-sk::after { background: linear-gradient(90deg, transparent, rgba(255,255,255,.06), transparent) !important; }
</style>
