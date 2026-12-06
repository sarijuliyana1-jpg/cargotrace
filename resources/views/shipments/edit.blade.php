@extends('layouts.app')
@section('title', 'Edit shipment')
@section('crumb', 'Edit shipment')
@section('content')
<div class="page-head">
    <div><div class="eyebrow">{{ __('RECORD SETTINGS') }}</div><h1 class="page-title">{{ __('Update') }} {{ $shipment->shipment_number }}</h1><p class="sub">{{ __('Change shipment details or the latest ETA.') }}</p></div>
    <a class="btn secondary" href="{{ route('shipments.show', $shipment) }}">← {{ __('Back') }}</a>
</div>
<div class="card">
    <form method="POST" action="{{ route('shipments.update', $shipment) }}">
        @csrf @method('PUT')
        @include('shipments.form')
        <button class="btn" type="submit">{{ __('Save changes') }}</button>
    </form>
</div>
@endsection
