@extends('layouts.app')
@section('title', 'Configuration')
@section('crumb', 'Configuration')
@section('content')
<div class="page-head">
    <div><div class="eyebrow">{{ __('ADMINISTRATION') }}</div><h1 class="page-title">{{ __('Configuration') }}</h1><p class="sub">{{ __('Group scenario parameters used by the delay rules.') }}</p></div>
</div>

<div class="grid split-even">
    <div class="card">
        <h2 class="section-title">{{ __('Delay threshold') }}</h2>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf @method('PUT')
            <div class="field">
                <label>{{ __('Delay threshold (hours)') }}</label>
                <input type="number" min="1" max="720" name="delay_threshold_hours" value="{{ old('delay_threshold_hours', $threshold) }}" required>
                <span class="hint">{{ __('A late shipment is flagged "over threshold" when its ETA is later than expected by more than this many hours. Saved in the database; the .env value (CARGOTRACE_DELAY_THRESHOLD) is only the default.') }}</span>
            </div>
            <button class="btn" type="submit">{{ __('Save') }}</button>
        </form>
    </div>

    <div class="card">
        <h2 class="section-title">{{ __('Group scenario (from .env)') }}</h2>
        <table>
            <tbody>
                <tr><td class="muted">{{ __('Group') }}</td><td>{{ $scenario['name'] }}</td></tr>
                <tr><td class="muted">{{ __('Route') }}</td><td>{{ $scenario['route'] }}</td></tr>
                <tr><td class="muted">{{ __('Main exception') }}</td><td>{{ __(str_replace('_', ' ', $scenario['primary_exception'])) }}</td></tr>
                <tr><td class="muted">{{ __('KPI') }}</td><td>{{ $scenario['kpi'] }}</td></tr>
                <tr><td class="muted">{{ __('Severity bands') }}</td><td>0–{{ $bands['low_max'] }} h {{ __('LOW') }} · &gt;{{ $bands['low_max'] }}–{{ $bands['medium_max'] }} h {{ __('MEDIUM') }} · &gt;{{ $bands['medium_max'] }} h {{ __('HIGH') }}</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
