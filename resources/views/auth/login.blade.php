<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|plus-jakarta-sans:500,600,700,800|amiri:400,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/login/main.tsx'])

    <script>
        window.__LOGIN__ = {
            csrf: @json(csrf_token()),
            status: @json(session('status')),
            canResetPassword: @json(Illuminate\Support\Facades\Route::has('password.request')),
            forgotUrl: @json(Illuminate\Support\Facades\Route::has('password.request') ? route('password.request') : '#'),
            signupUrl: @json(url('/signup')),
            appName: @json(config('app.name')),
        };
    </script>
</head>
<body class="bg-night-950 antialiased">
    <div id="login-root"></div>
</body>
</html>
