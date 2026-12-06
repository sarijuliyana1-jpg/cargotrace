<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#5A0F1E">
    <title>{{ __('cargotrace.public_track.title') }} · {{ __('cargotrace.app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-page">
<header class="public-header">
    <a class="brand" href="{{ route('track.index') }}" style="margin:0">
        <span class="brand-mark">
            <svg width="22" height="22" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                <path d="M20 3.5 35 12v16L20 36.5 5 28V12L20 3.5Z" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="m5.5 12 14.5 8.5L34.5 12M20 20.5v15" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
            </svg>
        </span>
        <span>Cargo<span class="brand-gold">T</span>race</span>
    </a>

    <div style="display:flex;align-items:center;gap:10px">
        <x-lang-switcher />
        @auth
            <a class="btn accent small" href="{{ route('dashboard') }}">{{ __('cargotrace.nav.dashboard') }}</a>
        @else
            <a class="btn accent small" href="{{ route('login') }}">{{ __('cargotrace.auth.title') }}</a>
        @endauth
    </div>
</header>

<section class="public-hero">
    <div class="eyebrow" style="color:var(--color-gold)">{{ __('cargotrace.public_track.eyebrow') }}</div>
    <h1>{{ __('cargotrace.public_track.heading') }}</h1>
    <p style="margin:0;opacity:.9">{{ __('cargotrace.public_track.subtitle') }}</p>

    <form class="public-search-box" method="GET" action="{{ route('track.index') }}">
        <input
            type="search"
            name="q"
            value="{{ $query }}"
            placeholder="{{ __('cargotrace.public_track.input_placeholder') }}"
            aria-label="{{ __('cargotrace.public_track.input_placeholder') }}"
            required
            autofocus
        >
        <button class="btn" type="submit" style="padding:12px 24px;border-radius:11px">⌖ {{ __('cargotrace.actions.track_now') }}</button>
    </form>

    @if ($samples->isNotEmpty())
        <div style="margin-top:12px;display:flex;justify-content:center;gap:8px;flex-wrap:wrap;font-size:12px;color:#F5E6D3">
            <span>{{ __('cargotrace.public_track.samples_hint') }}</span>
            @foreach ($samples as $sample)
                <a href="{{ route('track.index', ['q' => $sample]) }}" style="color:var(--color-gold);font-weight:700;text-decoration:underline">{{ $sample }}</a>
            @endforeach
        </div>
    @endif
</section>

<main class="public-wrap">
    @if ($query !== '' && ! $shipment)
        <div class="card" style="text-align:center;padding:34px">
            <h2 class="section-title">{{ __('cargotrace.public_track.not_found', ['query' => $query]) }}</h2>
        </div>
    @elseif ($shipment)
        <div class="card" style="margin-bottom:16px">
            <div class="page-head" style="margin-bottom:12px">
                <div>
                    <div class="eyebrow">{{ $shipment->origin->city }} → {{ $shipment->destination->city }}</div>
                    <h2 class="page-title" style="margin-bottom:4px">{{ $shipment->shipment_number }}</h2>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                        <x-pill :value="$shipment->current_status" />
                        <x-mode-badge :mode="$shipment->transport_mode" />
                        <span class="pill">{{ $shipment->isMultimodal() ? __('cargotrace.shipments.multimodal') : __('cargotrace.shipments.single_mode') }}</span>
                        <x-delay-badge :assessment="$assessment" :delivered="$shipment->isDelivered()" />
                    </div>
                </div>
                <div style="text-align:right">
                    <div class="muted small">{{ $shipment->isDelivered() ? __('cargotrace.shipments.actual_arrival') : __('cargotrace.shipments.latest_eta') }}</div>
                    <strong style="font-size:17px;color:var(--color-maroon)">{{ $assessment['eta']->format('d M Y, H:i') }}</strong>
                    <div class="muted small">{{ $shipment->carrier?->name }}</div>
                </div>
            </div>

            <div class="muted small" style="display:flex;justify-content:space-between">
                <span>{{ __('cargotrace.public_track.progress_label') }}</span>
                <strong>{{ $shipment->progressPercent() }}%</strong>
            </div>
            <div class="progress-track">
                <div class="progress-fill" style="width:{{ $shipment->progressPercent() }}%"></div>
            </div>
            <div class="reason {{ $assessment['exceeds_threshold'] ? 'critical' : ($assessment['is_delayed'] ? 'late' : '') }}" style="margin-top:10px">
                {{ $assessment['reason'] }}
            </div>
        </div>

        <div class="grid split">
            <div class="card">
                <h3 class="section-title">{{ __('cargotrace.shipments.route_map') }}</h3>
                <div
                    id="shipment-map"
                    class="map"
                    data-points="{{ json_encode($mapPayload['points']) }}"
                    data-legs="{{ json_encode($mapPayload['legs']) }}"
                    data-empty-text="{{ __('cargotrace.map.no_coords') }}"
                ></div>
                <div class="map-tile-notice" data-map-tile-notice hidden>{{ __('cargotrace.map.tile_fallback') }}</div>
            </div>

            <div class="card">
                <h3 class="section-title">{{ __('cargotrace.tracking.leg_progress') }}</h3>
                <div class="leg-summary">
                    @foreach ($shipment->legs as $leg)
                        <div style="padding:10px;border:1px solid var(--color-line);border-radius:10px;background:#fff">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
                                <strong>{{ __('cargotrace.shipments.leg_label', ['number' => $leg->leg_number]) }}</strong>
                                <x-mode-badge :mode="$leg->transport_mode" />
                            </div>
                            <div style="margin:4px 0">{{ $leg->origin->name }} → {{ $leg->destination->name }}</div>
                            <div class="muted small">
                                {{ $leg->carrier?->name ?? $shipment->carrier?->name }}
                                @if ($leg->vehicle_number) · {{ $leg->vehicle_number }} @endif
                                @if ($leg->document_number) · {{ $leg->document_number }} @endif
                            </div>
                            @if ($leg->expected_arrival_at)
                                <div class="muted small">ETA: {{ $leg->expected_arrival_at->format('d M Y H:i') }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card" style="margin-top:16px">
            <h3 class="section-title">{{ __('cargotrace.tracking.timeline_title') }}</h3>
            <div class="timeline">
                @forelse ($shipment->events->sortByDesc('occurred_at') as $event)
                    <div class="event {{ $event->is_exception ? 'exception' : '' }}">
                        <strong>{{ $event->is_exception ? __('cargotrace.statuses.EXCEPTION') : __('cargotrace.event_types.'.$event->event_type) }}</strong>
                        @unless ($event->is_exception)<x-pill :value="$event->status" />@endunless
                        <x-mode-badge :mode="$event->transport_mode" />
                        <p>{{ $event->occurred_at->format('d M Y · H:i') }} · {{ $event->location?->name ?? __('cargotrace.tracking.location_unspecified') }}</p>
                        <p>{{ $event->description }}</p>
                    </div>
                @empty
                    <p class="muted">{{ __('cargotrace.tracking.no_events') }}</p>
                @endforelse
            </div>
        </div>
    @endif
</main>
</body>
</html>
