@extends('layouts.app')
@section('title', 'Shipments')
@section('crumb', 'Shipments')
@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">{{ __('LOGISTICS MANAGEMENT') }}</div>
        <h1 class="page-title">{{ __('Shipments') }}</h1>
        <p class="sub">{{ __('Search, filter and manage shipment records.') }}</p>
    </div>
    @can('create', \App\Models\Shipment::class)
        <a class="btn" href="{{ route('shipments.create') }}">＋ {{ __('New shipment') }}</a>
    @endcan
</div>

<div class="card" style="margin-bottom:16px">
    <form class="filters" method="GET" action="{{ route('shipments.index') }}">
        <div class="field"><label>{{ __('Reference / customer') }}</label><input name="search" value="{{ request('search') }}" placeholder="e.g. SHP-2026"></div>
        <div class="field"><label>{{ __('Status') }}</label>
            <select name="status"><option value="">{{ __('All') }}</option>@foreach (\App\Models\Shipment::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __(str_replace('_', ' ', $s)) }}</option>@endforeach</select>
        </div>
        <div class="field"><label>{{ __('Carrier') }}</label>
            <select name="carrier_id"><option value="">{{ __('All') }}</option>@foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(request('carrier_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        </div>
        <div class="field"><label>{{ __('Transport mode') }}</label>
            <select name="transport_mode"><option value="">{{ __('All') }}</option>@foreach (['SEA' => 'Sea', 'AIR' => 'Air', 'LAND' => 'Land', 'MIXED' => 'Multimodal'] as $k => $label)<option value="{{ $k }}" @selected(request('transport_mode') === $k)>{{ __($label) }}</option>@endforeach</select>
        </div>
        <div class="field"><label>{{ __('Origin') }}</label>
            <select name="origin_location_id"><option value="">{{ __('All') }}</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('origin_location_id') == $l->id)>{{ $l->city }} · {{ $l->name }}</option>@endforeach</select>
        </div>
        <div class="field"><label>{{ __('Destination') }}</label>
            <select name="destination_location_id"><option value="">{{ __('All') }}</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('destination_location_id') == $l->id)>{{ $l->city }} · {{ $l->name }}</option>@endforeach</select>
        </div>
        <div class="field"><label>{{ __('Delay status') }}</label>
            <select name="delay">
                <option value="">{{ __('All') }}</option>
                <option value="on_time" @selected(request('delay') === 'on_time')>{{ __('On time') }}</option>
                <option value="late" @selected(request('delay') === 'late')>{{ __('Delayed (ETA > expected)') }}</option>
                <option value="over_threshold" @selected(request('delay') === 'over_threshold')>{{ __('Over delay threshold') }}</option>
            </select>
        </div>
        <div class="field"><label>{{ __('Expected arrival from') }}</label><input type="date" name="from" value="{{ request('from') }}"></div>
        <div class="field"><label>{{ __('Expected arrival to') }}</label><input type="date" name="to" value="{{ request('to') }}"></div>
        <div class="field"><label>{{ __('Sort by') }}</label>
            <select name="sort">
                @foreach (['created_at' => 'Created', 'shipment_number' => 'Reference', 'expected_arrival_at' => 'Expected arrival', 'expected_departure_at' => 'Expected departure', 'current_status' => 'Status'] as $k => $label)
                    <option value="{{ $k }}" @selected(request('sort', 'created_at') === $k)>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
        <div class="field"><label>{{ __('Direction') }}</label>
            <select name="dir"><option value="desc" @selected(request('dir', 'desc') === 'desc')>{{ __('Newest / Z–A') }}</option><option value="asc" @selected(request('dir') === 'asc')>{{ __('Oldest / A–Z') }}</option></select>
        </div>
        <div style="display:flex;gap:8px"><button class="btn" type="submit">{{ __('Apply') }}</button><a class="btn secondary" href="{{ route('shipments.index') }}">{{ __('Reset') }}</a></div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Route') }}</th><th>{{ __('Carrier') }}</th><th>{{ __('Expected arrival') }}</th><th>{{ __('Cargo value') }}</th><th>{{ __('Status') }}</th><th>{{ __('Delay') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($shipments as $s)
                <tr>
                    <td><a class="ref" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a><div class="muted small">{{ $s->cargo_type }}</div></td>
                    <td>{{ $s->customer->name }}</td>
                    <td>{{ $s->origin->city }} → {{ $s->destination->city }}<div style="margin-top:4px"><x-mode-badge :mode="$s->transport_mode" /></div></td>
                    <td>{{ $s->carrier->name }}</td>
                    <td>{{ $s->expected_arrival_at->translatedFormat('d M Y, H:i') }}</td>
                    <td class="num">{{ $s->formattedValue() }}</td>
                        <td><x-pill :value="$s->current_status" /></td>
                    <td><x-delay-badge :assessment="$s->eta_assessment" :delivered="$s->isDelivered()" /></td>
                    <td><a class="ref" href="{{ route('shipments.show', $s) }}">{{ __('Details') }} →</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted">{{ __('No shipments match your filters.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="muted small" style="margin-top:10px">{{ __('Showing :from–:to of :total', ['from' => $shipments->firstItem() ?? 0, 'to' => $shipments->lastItem() ?? 0, 'total' => $shipments->total()]) }}</div>
    {{ $shipments->links() }}
</div>
@endsection
