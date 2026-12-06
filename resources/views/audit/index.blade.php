@extends('layouts.app')
@section('title', 'Audit log')
@section('crumb', 'Audit log')
@section('content')
<div class="page-head">
    <div><div class="eyebrow">{{ __('ADMINISTRATION') }}</div><h1 class="page-title">{{ __('Audit log') }}</h1><p class="sub">{{ __('Who did what, when, and to which record.') }}</p></div>
</div>

<div class="card" style="margin-bottom:16px">
    <form class="filters" method="GET" action="{{ route('audit.index') }}">
        <div class="field"><label>{{ __('Action') }}</label>
            <select name="action"><option value="">{{ __('All') }}</option>@foreach ($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ __($a) }}</option>@endforeach</select>
        </div>
        <div class="field"><label>{{ __('Entity') }}</label>
            <select name="entity_type"><option value="">{{ __('All') }}</option>@foreach ($entities as $e)<option value="{{ $e }}" @selected(request('entity_type') === $e)>{{ __($e) }}</option>@endforeach</select>
        </div>
        <div style="display:flex;gap:8px"><button class="btn" type="submit">{{ __('Apply') }}</button><a class="btn secondary" href="{{ route('audit.index') }}">{{ __('Reset') }}</a></div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Actor') }}</th><th>{{ __('Action') }}</th><th>{{ __('Entity') }}</th><th>{{ __('Details') }}</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at?->translatedFormat('d M Y H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? __('System') }}</td>
                    <td><span class="pill blue">{{ __($log->action) }}</span></td>
                    <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                    <td class="muted small" style="white-space:normal;max-width:380px">{{ $log->details ? json_encode($log->details) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('No audit entries.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
