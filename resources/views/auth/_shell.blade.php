<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#5A0F1E">
    <title>@yield('title', __('cargotrace.auth.title')) · {{ __('cargotrace.app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
<main class="login-page">
    <section class="login-hero-col" aria-hidden="false">
        <div class="login-hero-topbar">
            <a class="login-track-link" href="{{ route('track.index') }}">
                <span>⌖</span>
                <span>{{ __('cargotrace.auth.track_without_login') }}</span>
            </a>
            <x-lang-switcher />
        </div>

        {{-- Offline animated SVG hero illustration (world map, sunset, pulsing pins, curved air path, ship, crane) --}}
        <svg class="login-hero-svg" viewBox="0 0 960 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <linearGradient id="ct-sky" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#35050F"/>
                    <stop offset="52%" stop-color="#5A0F1E"/>
                    <stop offset="82%" stop-color="#8B1A32"/>
                    <stop offset="100%" stop-color="#C9A24B" stop-opacity="0.72"/>
                </linearGradient>
                <radialGradient id="ct-sun" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#FFE6AE"/>
                    <stop offset="45%" stop-color="#C9A24B" stop-opacity="0.88"/>
                    <stop offset="100%" stop-color="#C9A24B" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="ct-sea" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#4A0B18"/>
                    <stop offset="100%" stop-color="#28040C"/>
                </linearGradient>
                <path id="ct-air-path" d="M 595 360 Q 430 165 215 265"/>
            </defs>

            <rect width="960" height="900" fill="url(#ct-sky)"/>
            <circle cx="480" cy="610" r="195" fill="url(#ct-sun)"/>
            <circle cx="480" cy="610" r="64" fill="#F6D58E" opacity="0.85"/>

            {{-- Dotted world map continents --}}
            <g fill="#FBF1E8">
                @foreach ([
                    [120,220],[142,212],[165,222],[188,236],[152,248],[172,262],[194,274],[214,258],[235,246],
                    [205,318],[226,336],[244,362],[232,392],[218,420],[238,442],
                    [395,214],[418,205],[442,212],[465,224],[426,238],[452,248],[474,258],[496,245],
                    [418,295],[442,312],[462,334],[478,365],[468,398],[448,424],[432,374],
                    [532,232],[558,225],[586,234],[614,244],[644,255],[672,268],[698,284],[654,296],[620,308],[584,294],[554,278],
                    [575,338],[596,358],[622,372],[648,386],[672,402],
                    [680,458],[710,468],[736,482],[714,504]
                ] as $idx => [$cx, $cy])
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $idx % 3 === 0 ? 3.4 : 2.6 }}" class="{{ $idx % 2 === 0 ? 'hero-twinkle' : 'hero-twinkle-delay' }}"/>
                @endforeach
            </g>

            {{-- Curved dashed shipping & air routes --}}
            <path d="M 605 368 Q 520 440 462 332 T 218 265" fill="none" stroke="#C9A24B" stroke-width="2.2" class="hero-route" opacity="0.88"/>
            <use href="#ct-air-path" fill="none" stroke="#FBF1E8" stroke-width="2" class="hero-route-air" opacity="0.72"/>

            {{-- Pulsing location pins --}}
            @foreach ([[595,360,'#C9A24B'],[462,332,'#FBF1E8'],[215,265,'#C9A24B']] as [$px, $py, $pc])
                <g transform="translate({{ $px }}, {{ $py }})">
                    <circle r="11" fill="none" stroke="{{ $pc }}" stroke-width="2" class="hero-pin-pulse"/>
                    <circle r="5" fill="{{ $pc }}"/>
                </g>
            @endforeach

            {{-- Animated airplane along curved path --}}
            <g>
                <animateMotion dur="9s" repeatCount="indefinite" rotate="auto">
                    <mpath href="#ct-air-path"/>
                </animateMotion>
                <path d="M -10 0 L 12 0 M -2 -8 L 4 0 L -2 8 M -8 -4 L -4 0 L -8 4" stroke="#FBF1E8" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
            </g>

            {{-- Port crane & containers silhouette on horizon --}}
            <g fill="#2B0610" opacity="0.92">
                <rect x="0" y="618" width="960" height="282" fill="url(#ct-sea)"/>
                <rect x="36" y="578" width="170" height="42"/>
                <rect x="48" y="554" width="38" height="24" fill="#7A1530" stroke="#C9A24B" stroke-width="1"/>
                <rect x="90" y="554" width="44" height="24" fill="#9D6F24" stroke="#C9A24B" stroke-width="1"/>
                <path d="M 92 578 L 106 462 L 126 462 L 138 578 Z M 74 476 L 238 456 L 238 465 L 74 484 Z M 196 465 L 196 520" stroke="#2B0610" stroke-width="5" fill="none"/>
                <rect x="188" y="518" width="16" height="12" fill="#C9A24B"/>
            </g>

            {{-- Bobbing container ship & water ripples --}}
            <g class="hero-ship">
                <g transform="translate(360, 594)">
                    <path d="M 0 28 L 230 28 L 212 52 L 14 52 Z" fill="#2B0610" stroke="#C9A24B" stroke-width="1.2"/>
                    <rect x="172" y="4" width="36" height="24" fill="#FBF1E8" opacity="0.9"/>
                    <rect x="180" y="-6" width="14" height="10" fill="#5A0F1E"/>
                    <rect x="34" y="10" width="38" height="18" fill="#8B1A32" stroke="#C9A24B" stroke-width="1"/>
                    <rect x="76" y="10" width="38" height="18" fill="#C9A24B"/>
                    <rect x="118" y="10" width="38" height="18" fill="#7A1530" stroke="#C9A24B" stroke-width="1"/>
                    <rect x="52" y="-8" width="36" height="18" fill="#C9A24B" opacity="0.9"/>
                    <rect x="94" y="-8" width="36" height="18" fill="#8B1A32" stroke="#C9A24B" stroke-width="1"/>
                </g>
            </g>
            <g stroke="#C9A24B" stroke-width="2" stroke-linecap="round" opacity="0.55">
                <line x1="330" y1="660" x2="430" y2="660" class="hero-ripple"/>
                <line x1="470" y1="672" x2="610" y2="672" class="hero-ripple"/>
                <line x1="250" y1="692" x2="380" y2="692" class="hero-ripple"/>
            </g>
        </svg>

        <div class="login-hero-footer">
            <span>{{ __('cargotrace.app.sidebar_desc') }}</span>
            <span>SEA · AIR · LAND · MULTIMODAL</span>
        </div>
    </section>

    <section class="login-panel">
        <svg class="login-curve" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
            <path d="M100 0 C26 0 0 24 0 50 C0 76 26 100 100 100"/>
        </svg>

        <div class="login-card">
            <a class="login-brand" href="{{ route('login') }}" aria-label="CargoTrace">
                <svg width="36" height="36" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                    <path d="M20 3.5 35 12v16L20 36.5 5 28V12L20 3.5Z" stroke="#5A0F1E" stroke-width="2.4" stroke-linejoin="round"/>
                    <path d="m5.5 12 14.5 8.5L34.5 12M20 20.5v15" stroke="#5A0F1E" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M12.5 7.8 27.5 16.3" stroke="#C9A24B" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
                <span class="login-brand-name">Cargo<span class="brand-gold">T</span>race</span>
            </a>
            <div class="login-tagline">{{ __('cargotrace.app.tagline') }}</div>

            @yield('card')

            <div class="login-mobile-links">
                <a class="login-forgot" href="{{ route('track.index') }}">⌖ {{ __('cargotrace.auth.track_without_login') }}</a>
                <x-lang-switcher />
            </div>
        </div>
    </section>
</main>
</body>
</html>
