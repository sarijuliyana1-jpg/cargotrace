<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#5A0A16">
    <title>@yield('title') · CargoTrace</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:600,700,800|inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
<main class="login-page" style="--login-bg: url('{{ asset('images/login-bg.jpg') }}')">
    <div class="login-art" aria-hidden="true"></div>
    @include('partials.login-fx')

    <nav class="auth-lang" aria-label="{{ __('Language') }}">
        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 1.8a8.2 8.2 0 1 0 0 16.4 8.2 8.2 0 0 0 0-16.4Zm5.9 7.4h-2.6a13 13 0 0 0-1.2-4.5 6.5 6.5 0 0 1 3.8 4.5Zm-5.9-5.9c.7.8 1.5 2.5 1.8 5.9H8.2c.3-3.4 1.1-5.1 1.8-5.9ZM7.9 4.7a13 13 0 0 0-1.2 4.5H4.1a6.5 6.5 0 0 1 3.8-4.5ZM4.1 10.8h2.6c.1 1.7.5 3.3 1.2 4.5a6.5 6.5 0 0 1-3.8-4.5Zm4.1 0h3.6c-.3 3.4-1.1 5.1-1.8 5.9-.7-.8-1.5-2.5-1.8-5.9Zm3.9 4.5c.7-1.2 1.1-2.8 1.2-4.5h2.6a6.5 6.5 0 0 1-3.8 4.5Z"/></svg>
        <a href="{{ route('locale.switch', 'id') }}" @class(['active' => app()->getLocale() === 'id']) hreflang="id" lang="id">ID</a>
        <a href="{{ route('locale.switch', 'en') }}" @class(['active' => app()->getLocale() === 'en']) hreflang="en" lang="en">EN</a>
    </nav>

    <section class="auth-card" aria-label="CargoTrace">
        <a class="auth-brand" href="{{ route('login') }}" aria-label="CargoTrace">
            <svg class="auth-cube" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <path d="M24 4 41 13.5v21L24 44 7 34.5v-21L24 4Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                <path d="m7.5 14 16.5 9.5L40.5 14M24 23.5V43" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="m24 23.5 8.5-4.9v9.8L24 33.3v-9.8Z" fill="#C9A063"/>
            </svg>
            <span class="auth-wordmark">Cargo<b>T</b>race</span>
        </a>
        <div class="auth-tagline"><span></span><em>{{ __('GLOBAL SHIPMENT TRACKING') }}</em><span></span></div>

        @yield('card')
    </section>
</main>
</body>
</html>
