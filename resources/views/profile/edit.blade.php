@extends('layouts.app')
@section('title', __('cargotrace.profile.title'))
@section('crumb', __('cargotrace.profile.title'))
@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">{{ __('cargotrace.profile.eyebrow') }}</div>
        <h1 class="page-title">{{ __('cargotrace.profile.title') }}</h1>
        <p class="sub">{{ __('cargotrace.profile.subtitle') }}</p>
    </div>
</div>

<div class="grid split-even">
    <div class="card">
        <h2 class="section-title">{{ __('cargotrace.profile.preferences_title') }}</h2>
        <form method="POST" action="{{ route('profile.preferences') }}">
            @csrf @method('PUT')
            <div class="field">
                <label>{{ __('cargotrace.profile.name') }}</label>
                <input name="name" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="field">
                <label>{{ __('cargotrace.profile.email') }}</label>
                <input value="{{ $user->email }}" disabled>
            </div>
            <div class="field">
                <label>{{ __('cargotrace.profile.role') }}</label>
                <input value="{{ __('cargotrace.roles.'.$user->role) }}" disabled>
            </div>
            <div class="field">
                <label>{{ __('cargotrace.profile.language') }}</label>
                @php($selectedLocale = old('locale', $user->locale ?? app()->getLocale()))
                <select name="locale" required>
                    <option value="id" @selected($selectedLocale === 'id')>🇮🇩 {{ __('cargotrace.app.locale_id') }}</option>
                    <option value="en" @selected($selectedLocale === 'en')>🇬🇧 {{ __('cargotrace.app.locale_en') }}</option>
                </select>
            </div>
            <button class="btn" type="submit">{{ __('cargotrace.profile.save_preferences') }}</button>
        </form>
    </div>

    <div class="card">
        <h2 class="section-title">{{ __('cargotrace.profile.password_title') }}</h2>
        <form method="POST" action="{{ route('profile.password') }}">
            @csrf @method('PUT')
            <div class="field">
                <label>{{ __('cargotrace.profile.current_password') }}</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="field">
                <label>{{ __('cargotrace.profile.new_password') }}</label>
                <input type="password" name="password" required>
            </div>
            <div class="field">
                <label>{{ __('cargotrace.profile.confirm_password') }}</label>
                <input type="password" name="password_confirmation" required>
            </div>
            <button class="btn" type="submit">{{ __('cargotrace.profile.update_password') }}</button>
        </form>
    </div>
</div>
@endsection
