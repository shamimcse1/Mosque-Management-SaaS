<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-gray-900">Student Management System</h2>
    </x-slot>

    {{-- Embed config for the portal SPA: a session-minted token + the target
         view. Runs during parse, before app.js boots Alpine. --}}
    <script>
        window.MM_EMBED = true;
        window.MM_TOKEN = @json($token);
        window.MM_VIEW  = @json($view);
    </script>

    @include('partials.portal-body')
</x-app-layout>
