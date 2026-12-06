<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __(trim($__env->yieldContent('title', 'Dashboard'))) }} · CargoTrace</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $user = auth()->user();
    $unread = $user->unreadNotificationCount();
    $inShipments = request()->routeIs('shipments.*');
@endphp
<div class="shell" data-shell>
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark"><svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M24 4 41 13.5v21L24 44 7 34.5v-21L24 4Z" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"/><path d="m7.5 14 16.5 9.5L40.5 14M24 23.5V43" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round"/><path d="m24 23.5 8.5-4.9v9.8L24 33.3v-9.8Z" fill="currentColor" opacity=".55"/></svg></span>
            <span>Cargo<b>Trace</b></span>
        </a>

        <nav class="nav" aria-label="{{ __('Main menu') }}">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon"><x-icon name="dashboard" :size="18" /></span><span>{{ __('Dashboard') }}</span></a>

            <details class="nav-group" @open($inShipments)>
                <summary class="nav-link {{ $inShipments ? 'active' : '' }}"><span class="nav-icon"><x-icon name="package" :size="18" /></span><span>{{ __('Shipments') }}</span><i class="chev" aria-hidden="true"></i></summary>
                <a class="nav-sub {{ request()->routeIs('shipments.index') ? 'on' : '' }}" href="{{ route('shipments.index') }}">{{ __('All shipments') }}</a>
                @can('create', \App\Models\Shipment::class)
                    <a class="nav-sub {{ request()->routeIs('shipments.create') ? 'on' : '' }}" href="{{ route('shipments.create') }}">{{ __('Create shipment') }}</a>
                @endcan
            </details>

            <a class="nav-link {{ request()->routeIs('tracking.index') ? 'active' : '' }}" href="{{ route('tracking.index') }}"><span class="nav-icon"><x-icon name="target" :size="18" /></span><span>{{ __('Tracking') }}</span></a>
            <a class="nav-link {{ request()->routeIs('exceptions.*') ? 'active' : '' }}" href="{{ route('exceptions.index') }}"><span class="nav-icon"><x-icon name="alert" :size="18" /></span><span>{{ __('Exceptions') }}</span></a>
            <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><span class="nav-icon"><x-icon name="bell" :size="18" /></span><span>{{ __('Notifications') }}</span></a>

            @if ($user->canManageShipments())
                <div class="nav-label">{{ __('REFERENCE DATA') }}</div>
                <a class="nav-link {{ request()->routeIs('carriers.*') ? 'active' : '' }}" href="{{ route('carriers.index') }}"><span class="nav-icon"><x-icon name="truck" :size="18" /></span><span>{{ __('Carriers') }}</span></a>
                <a class="nav-link {{ request()->routeIs('locations.*') ? 'active' : '' }}" href="{{ route('locations.index') }}"><span class="nav-icon"><x-icon name="pin" :size="18" /></span><span>{{ __('Locations') }}</span></a>
            @endif

            @if ($user->isAdmin())
                <div class="nav-label">{{ __('ADMINISTRATION') }}</div>
                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}"><span class="nav-icon"><x-icon name="users" :size="18" /></span><span>{{ __('Users') }}</span></a>
                <a class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}"><span class="nav-icon"><x-icon name="clipboard" :size="18" /></span><span>{{ __('Audit log') }}</span></a>
                <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.edit') }}"><span class="nav-icon"><x-icon name="settings" :size="18" /></span><span>{{ __('Configuration') }}</span></a>
            @endif

            <div class="nav-label">{{ __('PREFERENCES') }}</div>
            <a class="nav-link {{ request()->routeIs('preferences.*') ? 'active' : '' }}" href="{{ route('preferences.edit') }}"><span class="nav-icon"><x-icon name="globe" :size="18" /></span><span>{{ __('Language') }}</span></a>
        </nav>

        <div class="sidebar-bottom">CargoTrace<br>{{ __('Global Shipment Visibility & Tracking Platform') }}</div>
    </aside>
    <div class="scrim" data-sidebar-close></div>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn" type="button" data-sidebar-toggle aria-controls="sidebar" aria-label="{{ __('Toggle menu') }}"><span></span><span></span><span></span></button>

            <form class="search" method="GET" action="{{ route('tracking.index') }}" role="search">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M8.5 2a6.5 6.5 0 0 1 5.17 10.44l3.94 3.95a1 1 0 0 1-1.42 1.41l-3.94-3.94A6.5 6.5 0 1 1 8.5 2Zm0 2a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9Z"/></svg>
                <input type="search" name="q" value="{{ request()->routeIs('tracking.index') ? request('q') : '' }}" placeholder="{{ __('Search shipment, order, or tracking number…') }}" aria-label="{{ __('Search shipment, order, or tracking number…') }}">
            </form>

            <div class="userbox">
                <div class="lang-switch" role="group" aria-label="{{ __('Language') }}">
                    <a href="{{ route('locale.switch', 'id') }}" @class(['active' => app()->getLocale() === 'id'])>ID</a>
                    <a href="{{ route('locale.switch', 'en') }}" @class(['active' => app()->getLocale() === 'en'])>EN</a>
                </div>
                <a class="bell" href="{{ route('notifications.index') }}" title="{{ __('Notifications') }}" aria-label="{{ __('Notifications') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a6 6 0 0 0-6 6v3.6c0 .6-.2 1.2-.6 1.7L3.7 15.5A1.3 1.3 0 0 0 4.7 17.6h14.6a1.3 1.3 0 0 0 1-2.1l-1.7-2.2a2.8 2.8 0 0 1-.6-1.7V8a6 6 0 0 0-6-6Zm-2.2 17a2.3 2.3 0 0 0 4.4 0H9.8Z"/></svg>
                    @if ($unread)<span class="count">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                </a>
                <details class="user-menu">
                    <summary>
                        <span class="avatar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-4.4 0-8 2.2-8 5v1.5h16V19c0-2.8-3.6-5-8-5Z"/></svg></span>
                        <span class="who">{{ $user->name }}</span>
                        <i class="chev" aria-hidden="true"></i>
                    </summary>
                    <div class="user-pop">
                        <div class="user-pop-head"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span><em>{{ __($user->role) }}</em></div>
                        <a href="{{ route('preferences.edit') }}">{{ __('Language') }}</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
                    </div>
                </details>
            </div>
        </header>

        <main class="content">
            @if (session('success'))<div class="notice">{{ session('success') }}</div>@endif
            @if ($errors->any())
                <div class="notice error">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            @yield('content')

            <div class="footer-note">{{ __('CargoTrace · UAS Web Programming 2 · Demo data is synthetic. Map data © OpenStreetMap contributors.') }}</div>
        </main>
    </div>
</div>
@php
    // Texts used by resources/js/app.js (status names and transport modes are translated here).
    $ctLang = array_merge(trans('ui'), [
        'statuses' => collect(\App\Models\Shipment::STATUSES)->mapWithKeys(fn ($st) => [$st => __(str_replace('_', ' ', $st))])->all(),
        'modes' => ['SEA' => __('Sea'), 'AIR' => __('Air'), 'LAND' => __('Land'), 'MIXED' => __('Multimodal')],
    ]);
@endphp
<script>window.CT_LANG = {!! json_encode($ctLang, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@stack('scripts')
</body>
</html>
