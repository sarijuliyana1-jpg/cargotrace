@extends('layouts.app')
@section('title', 'Language')
@section('crumb', 'Language')
@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">{{ __('PREFERENCES') }}</div>
        <h1 class="page-title">{{ __('Language') }}</h1>
        <p class="sub">{{ __('Choose the language used across the whole application. It is saved on your account.') }}</p>
    </div>
</div>

<div class="card">
    <form method="POST" action="{{ route('preferences.update') }}">
        @csrf @method('PUT')
        <div class="lang-cards">
            @foreach (['id' => ['ID', 'Bahasa Indonesia', 'Indonesian'], 'en' => ['EN', 'English', 'Inggris']] as $code => [$flag, $name, $hint])
                <button type="submit" name="locale" value="{{ $code }}" @class(['lang-card', 'active' => app()->getLocale() === $code])>
                    <span class="flag">{{ $flag }}</span>
                    <span>{{ $name }}<small>{{ app()->getLocale() === $code ? __('Currently used') : strtoupper($code) }}</small></span>
                </button>
            @endforeach
        </div>
    </form>
</div>
@endsection
