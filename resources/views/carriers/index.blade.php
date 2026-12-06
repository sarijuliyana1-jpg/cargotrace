@extends('layouts.app')
@section('title', 'Carriers')
@section('crumb', 'Carriers')
@section('content')
@php $canWrite = auth()->user()->can('create', \App\Models\Carrier::class); @endphp
<div class="page-head">
    <div><div class="eyebrow">{{ __('REFERENCE DATA') }}</div><h1 class="page-title">{{ __('Carriers') }}</h1><p class="sub">{{ __('Logistics operators that move the shipments.') }}</p></div>
</div>

@if ($canWrite)
<div class="card" style="margin-bottom:16px">
    <h2 class="section-title">{{ __('Add a carrier') }}</h2>
    <form method="POST" action="{{ route('carriers.store') }}">
        @csrf
        <div class="form-grid">
            <div class="field"><label>{{ __('Name') }}</label><input name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label>{{ __('Code (unique)') }}</label><input name="code" value="{{ old('code') }}" required></div>
            <div class="field"><label>{{ __('Contact email') }}</label><input type="email" name="contact_email" value="{{ old('contact_email') }}"></div>
            <div class="field"><label>{{ __('Phone') }}</label><input name="phone" value="{{ old('phone') }}"></div>
            <div class="field"><label>{{ __('Website') }}</label><input type="url" name="website" value="{{ old('website') }}" placeholder="https://"></div>
            <div class="field"><label>&nbsp;</label><label style="font-weight:600"><input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : true) style="width:auto"> {{ __('Active') }}</label></div>
        </div>
        <button class="btn" type="submit">＋ {{ __('Save carrier') }}</button>
    </form>
</div>
@endif

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('Carrier') }}</th><th>{{ __('Code') }}</th><th>{{ __('Contact') }}</th><th>{{ __('Shipments') }}</th><th>{{ __('Status') }}</th>@if ($canWrite)<th>{{ __('Actions') }}</th>@endif</tr></thead>
            <tbody>
            @forelse ($carriers as $c)
                <tr>
                    <td><strong>{{ $c->name }}</strong>@if ($c->website)<div class="muted small">{{ $c->website }}</div>@endif</td>
                    <td>{{ $c->code }}</td>
                    <td>{{ $c->contact_email ?? '—' }}<div class="muted small">{{ $c->phone }}</div></td>
                    <td>{{ $c->shipments_count }}</td>
                    <td><span class="pill {{ $c->is_active ? 'green' : '' }}">{{ $c->is_active ? __('ACTIVE') : __('INACTIVE') }}</span></td>
                    @if ($canWrite)
                    <td>
                        <details><summary class="ref">{{ __('Edit') }}</summary>
                            <form method="POST" action="{{ route('carriers.update', $c) }}" class="edit-box">
                                @csrf @method('PUT')
                                <input name="name" value="{{ $c->name }}" required>
                                <input name="code" value="{{ $c->code }}" required>
                                <input type="email" name="contact_email" value="{{ $c->contact_email }}" placeholder="Email">
                                <input name="phone" value="{{ $c->phone }}" placeholder="Phone">
                                <input type="url" name="website" value="{{ $c->website }}" placeholder="Website">
                                <label><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> {{ __('Active') }}</label>
                                <button class="btn secondary small" type="submit">{{ __('Save changes') }}</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('carriers.destroy', $c) }}" onsubmit="return confirm('Delete this carrier?')">@csrf @method('DELETE')<button class="text-action" type="submit">{{ __('Delete') }}</button></form>
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $canWrite ? 6 : 5 }}" class="muted">{{ __('No carriers yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $carriers->links() }}
</div>
@endsection
