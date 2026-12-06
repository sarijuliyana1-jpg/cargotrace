@extends('layouts.app')
@section('title', 'Create shipment')
@section('crumb', 'Create shipment')
@section('content')
<div class="page-head">
    <div><div class="eyebrow">{{ __('NEW RECORD') }}</div><h1 class="page-title">{{ __('Create shipment') }}</h1><p class="sub">{{ __('Register a shipment and its expected schedule.') }}</p></div>
    <a class="btn secondary" href="{{ route('shipments.index') }}">← {{ __('Back') }}</a>
</div>
<div class="card">
    <form method="POST" action="{{ route('shipments.store') }}">
        @csrf
        @include('shipments.form')
        <button class="btn" type="submit">{{ __('Create shipment') }}</button>
    </form>
</div>
@endsection
