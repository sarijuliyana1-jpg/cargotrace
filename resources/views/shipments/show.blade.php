@extends('layouts.app')
@section('title', $shipment->shipment_number)
@section('crumb', 'Shipment details')
@section('content')
@php
    $canTrack = auth()->user()->can('manageTracking', $shipment);
    $current = collect($mapPoints)->whereIn('kind', ['tracking', 'exception'])->last() ?? collect($mapPoints)->first();
    $reasonClass = $assessment['exceeds_threshold'] ? 'critical' : ($assessment['is_delayed'] ? 'late' : '');
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">{{ __('SHIPMENT DETAILS') }}</div>
        <h1 class="page-title">{{ $shipment->shipment_number }}</h1>
        <p class="sub">{{ $shipment->origin->city }}, {{ $shipment->origin->country }} → {{ $shipment->destination->city }}, {{ $shipment->destination->country }}</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn secondary" href="{{ route('shipments.index') }}">← {{ __('Back') }}</a>
        @can('update', $shipment)<a class="btn" href="{{ route('shipments.edit', $shipment) }}">{{ __('Edit shipment') }}</a>@endcan
        @can('delete', $shipment)
            <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Delete this shipment?')">@csrf @method('DELETE')<button class="btn danger" type="submit">{{ __('Delete') }}</button></form>
        @endcan
    </div>
</div>

<div class="grid stats four">
    <div class="card"><div class="stat-top">{{ __('Current status') }}</div><div style="margin-top:12px"><x-pill :value="$shipment->current_status" /></div></div>
    <div class="card"><div class="stat-top">{{ __('Current location') }}</div><div class="stat-value" style="font-size:16px">{{ $shipment->currentLocation()?->name ?? __('Not reported yet') }}</div><div class="stat-note">{{ __('From the latest valid tracking event') }}</div></div>
    <div class="card"><div class="stat-top">{{ __('Expected arrival') }}</div><div class="stat-value" style="font-size:16px">{{ $shipment->expected_arrival_at->translatedFormat('d M Y H:i') }}</div></div>
    <div class="card"><div class="stat-top">{{ $shipment->isDelivered() ? __('Actual arrival') : __('Latest ETA') }}</div><div class="stat-value" style="font-size:16px">{{ $assessment['eta']->translatedFormat('d M Y H:i') }}</div><div style="margin-top:6px"><x-delay-badge :assessment="$assessment" :delivered="$shipment->isDelivered()" /></div></div>
</div>

<div class="card" style="margin-bottom:16px">
    <h2 class="section-title">{{ __('ETA & delay assessment') }}</h2>
    <div class="reason {{ $reasonClass }}">{{ $assessment['reason'] }}</div>
    <div class="muted small" style="margin-top:8px">
        {{ __('Values used: expected :expected · ETA :eta · delay :delay h · threshold :threshold h.', ['expected' => $assessment['expected_arrival']->translatedFormat('d M Y H:i'), 'eta' => $assessment['eta']->translatedFormat('d M Y H:i'), 'delay' => $assessment['delay_hours'], 'threshold' => $assessment['threshold_hours']]) }}
        {{ __('Severity bands: 0–6 h LOW, >6–24 h MEDIUM, >24 h HIGH.') }}
    </div>
</div>

<div class="grid split">
    <div class="card">
        <h2 class="section-title">{{ __('Route map') }}</h2>
        <div id="shipment-map" class="map" data-points="{{ json_encode($mapPoints) }}"></div>
        <div class="legend">
            <span><i class="map-type-port">P</i>{{ __('Port') }}</span>
            <span><i class="map-type-airport">A</i>{{ __('Airport') }}</span>
            <span><i class="map-kind-origin"></i>{{ __('Origin outline') }}</span>
            <span><i class="map-kind-destination"></i>{{ __('Destination outline') }}</span>
            <span><i class="map-kind-exception"></i>{{ __('Exception outline') }}</span>
        </div>
        @if ($current)
            <div class="weather-wrap">
                @include('partials.weather-card', ['title' => __('Weather near') . ' ' . $current['name'], 'lat' => $current['lat'], 'lng' => $current['lng']])
                <p class="weather-note">{{ __('Weather is shown as context only. It is not a prediction of delay. Weather data: Open-Meteo.') }}</p>
            </div>
        @endif
    </div>

    <div class="card">
        <h2 class="section-title">{{ __('Shipment information') }}</h2>
        <div class="grid" style="grid-template-columns:1fr 1fr;gap:16px">
            <div><div class="muted small">{{ __('Customer') }}</div><strong>{{ $shipment->customer->name }}</strong></div>
            <div><div class="muted small">{{ __('Carrier') }}</div><strong>{{ $shipment->carrier->name }}</strong></div>
            <div><div class="muted small">{{ __('Cargo type') }}</div><strong>{{ $shipment->cargo_type }}</strong></div>
            <div><div class="muted small">{{ __('Transport mode') }}</div><strong><x-mode-badge :mode="$shipment->transport_mode" /></strong></div>
            <div><div class="muted small">{{ __('Weight / volume') }}</div><strong>{{ $shipment->weight_kg }} kg · {{ $shipment->volume_cbm ?? '—' }} m³</strong></div>
            <div><div class="muted small">{{ __('Declared cargo value') }}</div><strong>{{ $shipment->formattedValue() }} @if ($shipment->declared_value !== null)<span class="muted small">({{ $shipment->currency }})</span>@endif</strong></div>
            <div><div class="muted small">{{ __('Expected departure') }}</div><strong>{{ $shipment->expected_departure_at->translatedFormat('d M Y H:i') }}</strong></div>
            <div><div class="muted small">{{ __('Expected arrival') }}</div><strong>{{ $shipment->expected_arrival_at->translatedFormat('d M Y H:i') }}</strong></div>
        </div>
        @if ($shipment->legs->isNotEmpty())
            <hr class="divider">
            <h3 class="section-title">{{ __('Route legs') }}</h3>
            <div class="leg-summary">
                @foreach ($shipment->legs as $leg)
                    <div><strong>{{ __('Leg') }} {{ $leg->leg_number }}</strong> · {{ $leg->origin->name }} → {{ $leg->destination->name }}
                        <x-mode-badge :mode="$leg->transport_mode" />
                    </div>
                @endforeach
            </div>
        @endif
        @if ($shipment->description)<hr class="divider"><div class="muted">{{ $shipment->description }}</div>@endif
        @if ($shipment->items->isNotEmpty())
            <hr class="divider">
            <h3 class="section-title">{{ __('Cargo items') }}</h3>
            <table>
                <thead><tr><th>{{ __('Description') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Weight (kg)') }}</th></tr></thead>
                <tbody>@foreach ($shipment->items as $item)<tr><td>{{ $item->description }}</td><td>{{ $item->quantity }}</td><td>{{ $item->weight_kg ?? '—' }}</td></tr>@endforeach</tbody>
            </table>
        @endif
    </div>
</div>

<div class="grid split" style="margin-top:16px">
    <div class="card">
        <h2 class="section-title">{{ __('Tracking timeline') }}</h2>
        <div class="timeline">
            @forelse ($shipment->events as $event)
                <div class="event {{ $event->is_exception ? 'exception' : '' }}">
                    <strong>{{ $event->is_exception ? __('EXCEPTION') : __(str_replace('_', ' ', $event->event_type)) }}</strong>
                    @unless ($event->is_exception)<x-pill :value="$event->status" />@endunless
                    <x-mode-badge :mode="$event->transport_mode" />
                    <p>{{ $event->occurred_at->translatedFormat('d M Y · H:i') }} · {{ $event->location?->name ?? __('Location not specified') }}@if ($event->latitude !== null) · {{ $event->latitude }}, {{ $event->longitude }}@endif</p>
                    <p>{{ $event->description }}</p>
                    @if ($event->creator)<p class="small">{{ __('Recorded by') }} {{ $event->creator->name }}</p>@endif
                </div>
            @empty
                <p class="muted">{{ __('No tracking events recorded.') }}</p>
            @endforelse
        </div>

        @if ($canTrack && ! $shipment->isDelivered())
            <hr class="divider">
            <h3 class="section-title">{{ __('Add tracking event') }}</h3>
            <form method="POST" action="{{ route('tracking.store', $shipment) }}">
                @csrf
                <div class="form-grid">
                    <div class="field"><label>{{ __('Event type') }}</label>
                        <select name="event_type" required>@foreach ($eventTypes as $t)<option value="{{ $t }}" @selected(old('event_type') === $t)>{{ __(str_replace('_', ' ', $t)) }}</option>@endforeach</select>
                    </div>
                    <div class="field"><label>{{ __('Time of event') }}</label><input type="datetime-local" name="occurred_at" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required></div>
                    <div class="field"><label>{{ __('Location') }}</label>
                        <select name="location_id"><option value="">{{ __('Not specified') }}</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id') == $l->id)>{{ $l->name }} · {{ $l->city }}</option>@endforeach</select>
                    </div>
                    @if ($shipment->transport_mode === 'MIXED')
                        <div class="field"><label>{{ __('Route leg') }}</label>
                            <select name="shipment_leg_id" required>@foreach ($shipment->legs as $leg)<option value="{{ $leg->id }}" @selected(old('shipment_leg_id') == $leg->id)>{{ __('Leg') }} {{ $leg->leg_number }} · {{ __(ucfirst(strtolower($leg->transport_mode))) }} · {{ $leg->origin->name }} → {{ $leg->destination->name }}</option>@endforeach</select>
                        </div>
                    @endif
                    <div class="field"><label>{{ __('Updated ETA (optional)') }}</label><input type="datetime-local" name="estimated_arrival_at" value="{{ old('estimated_arrival_at') }}"></div>
                    <div class="field"><label>{{ __('Latitude (optional)') }}</label><input type="number" step="0.0000001" name="latitude" value="{{ old('latitude') }}"></div>
                    <div class="field"><label>{{ __('Longitude (optional)') }}</label><input type="number" step="0.0000001" name="longitude" value="{{ old('longitude') }}"></div>
                    <div class="field full"><label>{{ __('Description') }}</label><textarea name="description" required>{{ old('description') }}</textarea></div>
                </div>
                <div class="hint" style="margin-bottom:10px">{{ __('Events are history: they are appended and never overwritten. Time must not be earlier than the latest event. Coordinates default to the chosen location.') }}</div>
                <button class="btn" type="submit">{{ __('Add event') }}</button>
            </form>
        @endif
    </div>

    <div class="card">
        <h2 class="section-title">{{ __('Status management') }}</h2>
        @if ($canTrack)
            @if ($nextStatuses)
                <form method="POST" action="{{ route('shipments.status', $shipment) }}">
                    @csrf
                    <div class="field"><label>{{ __('Next valid status') }}</label>
                        <select name="status" required>@foreach ($nextStatuses as $s)<option value="{{ $s }}" @selected(old('status') === $s)>{{ __(str_replace('_', ' ', $s)) }}</option>@endforeach</select>
                        <span class="hint">{{ __('Flow: CREATED → BOOKED → PICKED UP → IN TRANSIT → DELIVERED. Other changes are rejected by the server.') }}</span>
                    </div>
                    <div class="field"><label>{{ __('Time') }}</label><input type="datetime-local" name="occurred_at" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}"></div>
                    <div class="field"><label>{{ __('Location (optional)') }}</label>
                        <select name="location_id"><option value="">{{ __('Default') }}</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id') == $l->id)>{{ $l->name }} · {{ $l->city }}</option>@endforeach</select>
                    </div>
                    @if ($shipment->transport_mode === 'MIXED')
                        <div class="field"><label>{{ __('Route leg') }}</label>
                            <select name="shipment_leg_id" required>@foreach ($shipment->legs as $leg)<option value="{{ $leg->id }}" @selected(old('shipment_leg_id') == $leg->id)>{{ __('Leg') }} {{ $leg->leg_number }} · {{ __(ucfirst(strtolower($leg->transport_mode))) }} · {{ $leg->origin->name }} → {{ $leg->destination->name }}</option>@endforeach</select>
                        </div>
                    @endif
                    <div class="field"><label>{{ __('Note (optional)') }}</label><input name="description" maxlength="1000"></div>
                    <button class="btn" type="submit">{{ __('Update status') }}</button>
                </form>
            @else
                <p class="muted">{{ __('DELIVERED is a terminal status. No further transitions are possible.') }}</p>
            @endif
        @else
            <p class="muted">{{ __('Status is managed by the logistics operator.') }}</p>
        @endif

        <hr class="divider">
        <h2 class="section-title">{{ __('Exceptions') }}</h2>
        @forelse ($shipment->exceptions as $ex)
            <div style="padding:10px 0;border-bottom:1px solid var(--color-line)">
                <strong>{{ __(str_replace('_', ' ', $ex->type)) }}</strong> <x-pill :value="$ex->severity" /> <x-pill :value="$ex->status" />
                <p class="muted small" style="margin:6px 0">{{ $ex->description }}</p>
                <p class="muted small" style="margin:0">{{ __('Detected') }} {{ $ex->detected_at->translatedFormat('d M Y H:i') }}@if ($ex->resolved_at) · {{ __('Resolved') }} {{ $ex->resolved_at->translatedFormat('d M Y H:i') }}@endif</p>
                @if ($canTrack && ! $ex->isResolved())
                    <form method="POST" action="{{ route('exceptions.update', $ex) }}" style="display:flex;gap:8px;margin-top:8px">
                        @csrf @method('PATCH')
                        <select name="status" style="padding:7px;border:1px solid var(--color-line);border-radius:7px">
                            @foreach (\App\Services\ExceptionService::TRANSITIONS[$ex->status] as $next)<option value="{{ $next }}">{{ __($next) }}</option>@endforeach
                        </select>
                        <button class="btn secondary small" type="submit">{{ __('Save') }}</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="muted">{{ __('No exceptions recorded.') }}</p>
        @endforelse

        @if ($canTrack && ! $shipment->isDelivered())
            <hr class="divider">
            <h3 class="section-title">{{ __('Report an exception') }}</h3>
            <form method="POST" action="{{ route('exceptions.store', $shipment) }}">
                @csrf
                <div class="field"><label>{{ __('Type') }}</label>
                    <select name="type">@foreach (\App\Models\ShipmentException::TYPES as $t)<option value="{{ $t }}" @selected(old('type') === $t)>{{ __(str_replace('_', ' ', $t)) }}</option>@endforeach</select>
                </div>
                <div class="field"><label>{{ __('Severity') }}</label>
                    <select name="severity">@foreach (\App\Models\ShipmentException::SEVERITIES as $s)<option value="{{ $s }}" @selected(old('severity') === $s)>{{ __($s) }}</option>@endforeach</select>
                </div>
                <div class="field"><label>{{ __('Description') }}</label><textarea name="description" required></textarea></div>
                <button class="btn" type="submit">{{ __('Create exception') }}</button>
            </form>
        @endif
    </div>
</div>
@endsection
