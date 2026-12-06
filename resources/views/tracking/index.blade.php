@extends('layouts.app')
@section('title', 'Tracking')
@section('crumb', 'Tracking')
@section('content')
<section class="panel track-hero">
    <div>
        <h1>{{ __('Track a shipment') }}</h1>
        <p class="muted">{{ __('Enter a tracking number to see where the shipment is, its route and its full history.') }}</p>
    </div>
    <form class="track-form" method="GET" action="{{ route('tracking.index') }}" role="search">
        <input type="search" name="q" value="{{ $query }}" placeholder="SHP-2026-0001" autocomplete="off" required autofocus aria-label="{{ __('Tracking number') }}">
        <button class="btn" type="submit">{{ __('Track') }}</button>
    </form>
</section>

@if ($shipment)
    @php
        $delivered = $shipment->isDelivered();
        $steps = \App\Models\Shipment::STATUSES;
        $currentIndex = array_search($shipment->current_status, $steps, true);
    @endphp

    <section class="panel track-summary">
        <div class="track-title">
            <div>
                <div class="eyebrow">{{ __('Tracking number') }}</div>
                <h2>{{ $shipment->shipment_number }}</h2>
                <div class="track-badges">
                    <x-mode-badge :mode="$shipment->transport_mode" />
                    <x-pill :value="$shipment->current_status" />
                    <x-delay-badge :assessment="$assessment" :delivered="$delivered" />
                </div>
            </div>
            <a class="btn secondary" href="{{ route('shipments.show', $shipment) }}">{{ __('Open full details') }} →</a>
        </div>

        <ol class="steps" aria-label="{{ __('Shipment progress') }}">
            @foreach ($steps as $i => $step)
                <li class="{{ $i < $currentIndex || $delivered ? 'done' : ($i === $currentIndex ? 'now' : '') }}">
                    <span class="dot">@if ($i < $currentIndex || $delivered)✓@else{{ $i + 1 }}@endif</span>
                    <b>{{ __(str_replace('_', ' ', $step)) }}</b>
                    <small>{{ isset($reached[$step]) ? $reached[$step]->translatedFormat('d M, H:i') : '—' }}</small>
                </li>
            @endforeach
        </ol>

        <div class="info-tiles">
            <div><span>{{ __('Origin') }}</span><b>{{ $shipment->origin->city }}</b><small>{{ $shipment->origin->name }}</small></div>
            <div><span>{{ __('Destination') }}</span><b>{{ $shipment->destination->city }}</b><small>{{ $shipment->destination->name }}</small></div>
            <div><span>{{ __('Current location') }}</span><b>{{ $current?->city ?? $shipment->origin->city }}</b><small>{{ $current?->name ?? __('Not reported yet') }}</small></div>
            <div><span>{{ $delivered ? __('Actual arrival') : __('Latest ETA') }}</span><b>{{ $assessment['eta']->translatedFormat('d M Y H:i') }}</b><small>{{ __('Expected arrival') }}: {{ $assessment['expected_arrival']->translatedFormat('d M Y H:i') }}</small></div>
            <div><span>{{ __('Carrier') }}</span><b>{{ $shipment->carrier->name }}</b><small>{{ $shipment->cargo_type }}</small></div>
            <div class="{{ $assessment['is_delayed'] ? 'warn' : '' }}"><span>{{ __('Estimated delay') }}</span><b>{{ $assessment['is_delayed'] ? '+' . $assessment['delay_label'] : __('On schedule') }}</b><small>{{ $assessment['is_delayed'] ? __($assessment['severity']) . ' · ' . __('threshold') . ' ' . $assessment['threshold_hours'] . ' h' : __('ETA matches the expected arrival') }}</small></div>
            <div><span>{{ __('Declared cargo value') }}</span><b>{{ $shipment->formattedValue() }}</b><small>{{ $shipment->declared_value !== null ? $shipment->currency : __('Not stated') }}</small></div>
        </div>
    </section>

    <div class="grid track-grid">
        <section class="panel">
            <div class="panel-head"><h2>{{ __('Route map') }}</h2></div>
            <div id="shipment-map" class="map tall" data-points="{{ json_encode($mapPoints) }}"></div>
            @if ($shipment->legs->count() > 1 || $shipment->transport_mode === 'MIXED')
                <div class="leg-chips">
                    @foreach ($shipment->legs as $leg)
                        <span class="leg-chip"><b>{{ __('Leg') }} {{ $leg->leg_number }}</b> <x-mode-badge :mode="$leg->transport_mode" /> {{ $leg->origin->city }} → {{ $leg->destination->city }}</span>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head"><h2>{{ __('Tracking timeline') }}</h2></div>
            <div class="timeline scroll">
                @forelse ($shipment->events->sortByDesc('occurred_at') as $event)
                    <div class="event {{ $event->is_exception ? 'exception' : '' }}">
                        <strong>{{ $event->is_exception ? __('EXCEPTION') : __(str_replace('_', ' ', $event->event_type)) }}</strong>
                        <x-mode-badge :mode="$event->transport_mode" />
                        <div class="muted small">{{ $event->occurred_at->translatedFormat('d M Y H:i') }} · {{ $event->location?->name ?? __('Location not specified') }}</div>
                        @if ($event->description)<div>{{ $event->description }}</div>@endif
                    </div>
                @empty
                    <p class="muted">{{ __('No tracking events recorded.') }}</p>
                @endforelse
            </div>
        </section>
    </div>

    @php $wxHere = $current ?? $shipment->origin; @endphp
    <section class="panel">
        <div class="panel-head"><h2>{{ __('Weather forecast') }}</h2><span class="muted small">{{ __('Open-Meteo · 5 days') }}</span></div>
        <div class="weather-grid">
            @if ($wxHere->hasCoordinates())
                @include('partials.weather-card', ['title' => ($current ? __('Current location') : __('Origin')) . ': ' . $wxHere->city, 'lat' => $wxHere->latitude, 'lng' => $wxHere->longitude])
            @endif
            @if ($shipment->destination->hasCoordinates())
                @include('partials.weather-card', ['title' => __('Destination') . ': ' . $shipment->destination->city, 'lat' => $shipment->destination->latitude, 'lng' => $shipment->destination->longitude])
            @endif
        </div>
        <p class="weather-note">{{ __('Weather is shown as context only. It is not a prediction of delay. Weather data: Open-Meteo.') }}</p>
    </section>
@elseif ($query !== '' && $matches->isNotEmpty())
    <section class="panel">
        <div class="panel-head"><h2>{{ __(':n shipments match your search', ['n' => $matches->count()]) }}</h2></div>
        <div class="table-wrap">
            <table class="soft">
                <thead><tr><th>{{ __('Tracking number') }}</th><th>{{ __('Route') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @foreach ($matches as $s)
                    <tr>
                        <td><a class="ref" href="{{ route('tracking.index', ['q' => $s->shipment_number]) }}">{{ $s->shipment_number }}</a></td>
                        <td>{{ $s->origin->city }} → {{ $s->destination->city }}</td>
                        <td><x-mode-badge :mode="$s->transport_mode" /></td>
                        <td><x-pill :value="$s->current_status" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@elseif ($query !== '')
    <section class="panel empty-state">
        <div class="empty-icon">⌖</div>
        <h2>{{ __('No shipment found') }}</h2>
        <p class="muted">{{ __('We could not find a shipment for ":q". Check the tracking number and try again.', ['q' => $query]) }}</p>
    </section>
@else
    <section class="panel">
        <div class="panel-head"><h2>{{ __('Active shipments') }}</h2><a class="view-all" href="{{ route('shipments.index') }}">{{ __('View all') }} →</a></div>
        <div class="table-wrap">
            <table class="soft">
                <thead><tr><th>{{ __('Tracking number') }}</th><th>{{ __('Route') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($active as $s)
                    <tr>
                        <td><a class="ref" href="{{ route('tracking.index', ['q' => $s->shipment_number]) }}">{{ $s->shipment_number }}</a></td>
                        <td>{{ $s->origin->city }} → {{ $s->destination->city }}</td>
                        <td><x-mode-badge :mode="$s->transport_mode" /></td>
                        <td><x-pill :value="$s->current_status" /></td>
                        <td><a class="btn secondary small" href="{{ route('tracking.index', ['q' => $s->shipment_number]) }}">{{ __('Track') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">{{ __('No shipments yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
