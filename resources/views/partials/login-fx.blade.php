{{-- Animated layer drawn on top of public/images/login-bg.jpg.
     It uses the same 1600x900 coordinate system and "slice" scaling as the CSS background (cover, left centre),
     so pins, chips and routes stay aligned at any screen size. --}}
@php
    // Tip of every map pin on the artwork (x, y).
    $pins = [[188, 296], [500, 292], [793, 331], [285, 434], [561, 476], [864, 507]];
    // Flight / shipping arcs between the pins (SVG paths) and animation timing.
    $routes = [
        ['d' => 'M188,296 Q344,206 500,292', 'dur' => 5.2, 'delay' => 0],
        ['d' => 'M500,292 Q646,190 793,331', 'dur' => 5.8, 'delay' => 1.1],
        ['d' => 'M285,434 Q330,250 500,292', 'dur' => 4.6, 'delay' => 2.0],
        ['d' => 'M285,434 Q420,237 561,476', 'dur' => 6.2, 'delay' => 0.6],
        ['d' => 'M561,476 Q712,358 864,507', 'dur' => 5.4, 'delay' => 2.8],
    ];
    mt_srand(11);
    $embers = [];
    for ($i = 0; $i < 18; $i++) {
        $embers[] = ['x' => mt_rand(40, 900), 'y' => mt_rand(480, 880), 'r' => mt_rand(8, 22) / 10, 'dur' => mt_rand(60, 120) / 10, 'delay' => mt_rand(0, 90) / 10];
    }
@endphp
<svg class="login-fx" viewBox="0 0 1600 900" preserveAspectRatio="xMinYMid slice" aria-hidden="true" focusable="false">
    <defs>
        <radialGradient id="fx-pin-glow">
            <stop offset="0" stop-color="#ffd9a8" stop-opacity=".85"/>
            <stop offset="1" stop-color="#ff9a6a" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="fx-sweep" x1="0" x2="1" y1="0" y2="0">
            <stop offset="0" stop-color="#ffd2a6" stop-opacity="0"/>
            <stop offset=".5" stop-color="#ffd2a6" stop-opacity=".5"/>
            <stop offset="1" stop-color="#ffd2a6" stop-opacity="0"/>
        </linearGradient>
        <clipPath id="fx-map-clip"><rect x="0" y="60" width="940" height="560"/></clipPath>
    </defs>

    {{-- 1. Light sweep that slowly crosses the world map --}}
    <g clip-path="url(#fx-map-clip)" class="fx-sweep-wrap">
        <rect class="fx-sweep" x="-260" y="40" width="260" height="600" fill="url(#fx-sweep)" transform="skewX(-18)"/>
    </g>

    {{-- 2. Glowing route trails that keep travelling between the pins --}}
    <g fill="none" stroke-linecap="round">
        @foreach ($routes as $r)
            <path class="fx-trail" d="{{ $r['d'] }}" pathLength="500" style="animation-duration: {{ $r['dur'] }}s; animation-delay: {{ $r['delay'] }}s"/>
        @endforeach
    </g>

    {{-- 3. Pulsing pins --}}
    @foreach ($pins as $i => [$x, $y])
        <g transform="translate({{ $x }} {{ $y }})">
            <circle class="fx-pin-glow" cx="0" cy="-24" r="30" fill="url(#fx-pin-glow)" style="animation-delay: {{ $i * 0.45 }}s"/>
            <ellipse class="fx-ring" rx="9" ry="3.6" style="animation-delay: {{ $i * 0.45 }}s"/>
            <ellipse class="fx-ring" rx="9" ry="3.6" style="animation-delay: {{ $i * 0.45 + 1.4 }}s"/>
        </g>
    @endforeach

    {{-- 4. A small aircraft flying the route America -> Europe -> Asia --}}
    <g class="fx-plane">
        <path d="M14,0 L2,-3 L-6,-13 L-10,-13 L-6,-2 L-14,-1 L-17,-6 L-20,-6 L-18,0 L-20,6 L-17,6 L-14,1 L-6,2 L-10,13 L-6,13 L2,3 Z" fill="#fff"/>
        <animateMotion dur="12s" repeatCount="indefinite" rotate="auto" keyTimes="0;1" keyPoints="0;1" calcMode="linear"
                       path="M188,296 Q344,206 500,292 Q646,190 793,331"/>
    </g>

    {{-- 5. Ship and plane chips on the artwork glow in turns --}}
    <rect class="fx-chip" x="424" y="531" width="91" height="66" rx="20" fill="none"/>
    <rect class="fx-chip delay" x="533" y="531" width="92" height="66" rx="20" fill="none"/>

    {{-- 6. Water glitter around the ship --}}
    <g fill="none" stroke-linecap="round">
        @foreach ([[60, 812, 0], [170, 836, 1.2], [300, 860, 2.4], [420, 822, 0.7], [540, 846, 1.9], [650, 872, 3.1], [110, 880, 2.0], [250, 800, 3.4]] as [$wx, $wy, $wd])
            <path class="fx-wave" d="M{{ $wx }},{{ $wy }} q22,-6 44,0 t44,0" style="animation-delay: {{ $wd }}s"/>
        @endforeach
    </g>

    {{-- 7. Embers rising from the horizon --}}
    @foreach ($embers as $e)
        <circle class="fx-ember" cx="{{ $e['x'] }}" cy="{{ $e['y'] }}" r="{{ $e['r'] }}" style="animation-duration: {{ $e['dur'] }}s; animation-delay: {{ $e['delay'] }}s"/>
    @endforeach
</svg>
