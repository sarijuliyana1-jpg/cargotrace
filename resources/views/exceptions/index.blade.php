@extends('layouts.app')
@section('title', 'Exceptions')
@section('crumb', 'Exceptions')
@section('content')
<div class="page-head">
    <div><div class="eyebrow">{{ __('EXCEPTION MANAGEMENT') }}</div><h1 class="page-title">{{ __('Exceptions') }}</h1><p class="sub">{{ __('Customs holds, weather delays, damage and other disruptions.') }}</p></div>
</div>

<div class="card" style="margin-bottom:16px">
    <form class="filters" method="GET" action="{{ route('exceptions.index') }}">
        <div class="field"><label>{{ __('Status') }}</label>
            <select name="status"><option value="">{{ __('All') }}</option>@foreach (\App\Models\ShipmentException::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __($s) }}</option>@endforeach</select>
        </div>
        <div class="field"><label>{{ __('Severity') }}</label>
            <select name="severity"><option value="">{{ __('All') }}</option>@foreach (\App\Models\ShipmentException::SEVERITIES as $s)<option value="{{ $s }}" @selected(request('severity') === $s)>{{ __($s) }}</option>@endforeach</select>
        </div>
        <div class="field"><label>{{ __('Type') }}</label>
            <select name="type"><option value="">{{ __('All') }}</option>@foreach (\App\Models\ShipmentException::TYPES as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ __(str_replace('_', ' ', $t)) }}</option>@endforeach</select>
        </div>
        <div style="display:flex;gap:8px"><button class="btn" type="submit">{{ __('Apply') }}</button><a class="btn secondary" href="{{ route('exceptions.index') }}">{{ __('Reset') }}</a></div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('Shipment') }}</th><th>{{ __('Type') }}</th><th>{{ __('Severity') }}</th><th>{{ __('Status') }}</th><th>{{ __('Detected') }}</th><th>{{ __('Resolved') }}</th><th>{{ __('Description') }}</th></tr></thead>
            <tbody>
            @forelse ($exceptions as $e)
                <tr>
                    <td><a class="ref" href="{{ route('shipments.show', $e->shipment) }}">{{ $e->shipment->shipment_number }}</a><div class="muted small">{{ $e->shipment->customer->name }}</div></td>
                    <td>{{ __(str_replace('_', ' ', $e->type)) }}</td>
                    <td><x-pill :value="$e->severity" /></td>
                    <td><x-pill :value="$e->status" /></td>
                    <td>{{ $e->detected_at->translatedFormat('d M Y H:i') }}</td>
                    <td>{{ $e->resolved_at?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                    <td style="white-space:normal;max-width:320px">{{ $e->description }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">{{ __('No exceptions found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $exceptions->links() }}
</div>
@endsection
