@extends('layouts.app')
@section('title', 'Locations')
@section('crumb', 'Locations')
@section('content')
@php $canWrite = auth()->user()->can('create', \App\Models\Location::class); @endphp
<div class="page-head">
    <div><div class="eyebrow">{{ __('REFERENCE DATA') }}</div><h1 class="page-title">{{ __('Locations') }}</h1><p class="sub">{{ __('Ports, airports, warehouses, borders and customs points used as origin, destination and tracking points.') }}</p></div>
</div>

@if ($canWrite)
<div class="card" style="margin-bottom:16px">
    <h2 class="section-title">{{ __('Add a location') }}</h2>
    <form method="POST" action="{{ route('locations.store') }}" data-geocode>
        @csrf
        <div class="form-grid">
            <div class="field"><label>{{ __('Name') }}</label><input name="name" value="{{ old('name') }}" placeholder="Port of Singapore" required></div>
            <div class="field"><label>{{ __('Type') }}</label>
                <select name="type" required>@foreach (\App\Models\Location::TYPES as $t)<option value="{{ $t }}" @selected(old('type', 'PORT') === $t)>{{ __($t) }}</option>@endforeach</select>
            </div>
            <div class="field"><label>{{ __('City') }}</label><input name="city" value="{{ old('city') }}" required></div>
            <div class="field"><label>{{ __('Country') }}</label><input name="country" value="{{ old('country') }}" required></div>
            <div class="field full"><label>{{ __('Address (optional)') }}</label><input name="address" value="{{ old('address') }}"></div>
            <div class="field"><label>{{ __('Latitude') }}</label><input type="number" step="0.0000001" min="-90" max="90" name="latitude" value="{{ old('latitude') }}"></div>
            <div class="field"><label>{{ __('Longitude') }}</label><input type="number" step="0.0000001" min="-180" max="180" name="longitude" value="{{ old('longitude') }}"></div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <button class="btn" type="submit">＋ {{ __('Save location') }}</button>
            <button class="btn accent" type="button" data-geocode-btn data-url="{{ route('integrations.geocode') }}">{{ __('Find coordinates') }}</button>
            <span class="hint" data-geocode-status>{{ __('Coordinates are looked up automatically on save when left empty (OpenStreetMap Nominatim).') }}</span>
        </div>
    </form>
</div>
@endif

<div class="card">
    <h2 class="section-title">{{ __('Saved locations') }} ({{ $locations->total() }})</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('Location') }}</th><th>{{ __('City / Country') }}</th><th>{{ __('Type') }}</th><th>{{ __('Tracking points') }}</th><th>{{ __('Coordinates') }}</th>@if ($canWrite)<th>{{ __('Actions') }}</th>@endif</tr></thead>
            <tbody>
            @forelse ($locations as $l)
                <tr>
                    <td><strong>{{ $l->name }}</strong>@if ($l->address)<div class="muted small">{{ $l->address }}</div>@endif</td>
                    <td>{{ $l->city }}, {{ $l->country }}</td>
                    <td><span class="pill">{{ __($l->type ?? 'OTHER') }}</span></td>
                    <td>{{ $l->tracking_events_count }}</td>
                    <td class="muted">{{ $l->latitude ?? '—' }}, {{ $l->longitude ?? '—' }}</td>
                    @if ($canWrite)
                    <td>
                        <details><summary class="ref">{{ __('Edit') }}</summary>
                            <form method="POST" action="{{ route('locations.update', $l) }}" class="edit-box" data-geocode>
                                @csrf @method('PUT')
                                <input name="name" value="{{ $l->name }}" required>
                                <input name="city" value="{{ $l->city }}" required>
                                <input name="country" value="{{ $l->country }}" required>
                                <select name="type">@foreach (\App\Models\Location::TYPES as $t)<option value="{{ $t }}" @selected($l->type === $t)>{{ __($t) }}</option>@endforeach</select>
                                <input name="address" value="{{ $l->address }}" placeholder="Address">
                                <input type="number" step="0.0000001" min="-90" max="90" name="latitude" value="{{ $l->latitude }}" placeholder="{{ __('Latitude') }}">
                                <input type="number" step="0.0000001" min="-180" max="180" name="longitude" value="{{ $l->longitude }}" placeholder="{{ __('Longitude') }}">
                                <button class="btn accent small" type="button" data-geocode-btn data-url="{{ route('integrations.geocode') }}">{{ __('Find coordinates') }}</button>
                                <span class="hint" data-geocode-status></span>
                                <button class="btn secondary small" type="submit">{{ __('Save changes') }}</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('locations.destroy', $l) }}" onsubmit="return confirm('Delete this location?')">@csrf @method('DELETE')<button class="text-action" type="submit">{{ __('Delete') }}</button></form>
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $canWrite ? 6 : 5 }}" class="muted">{{ __('No locations yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $locations->links() }}
</div>
@endsection
