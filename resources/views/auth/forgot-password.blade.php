@extends('layouts.auth')
@section('title', __('Forgot password'))

@section('card')
    <p class="auth-eyebrow">{{ __('FORGOT PASSWORD') }}</p>
    <h1 class="auth-title">{{ __('Reset your password') }}</h1>
    <p class="auth-desc">{{ __('Enter your account e-mail and we will send you a link to choose a new password.') }}</p>

    @if (session('status'))<div class="auth-status">{{ session('status') }}</div>@endif
    @if (session('dev_reset_url'))
        <div class="auth-dev">
            <strong>{{ __('Local mode') }}</strong>
            <p>{{ __('No mail server is configured, so the reset link is shown here instead of being e-mailed.') }}</p>
            <a class="auth-submit auth-submit-light" href="{{ session('dev_reset_url') }}">{{ __('Open the reset link') }}</a>
        </div>
    @endif

    <form class="auth-form" method="POST" action="{{ route('password.email') }}" data-login-form>
        @csrf
        <div class="auth-field">
            <label for="email"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2.5 4.75A1.75 1.75 0 0 1 4.25 3h11.5a1.75 1.75 0 0 1 1.75 1.75v10.5A1.75 1.75 0 0 1 15.75 17H4.25a1.75 1.75 0 0 1-1.75-1.75V4.75Zm1.7.04 5.34 4.42a.72.72 0 0 0 .92 0l5.34-4.42H4.2Zm11.8 1.93-4.45 3.68a2.42 2.42 0 0 1-3.1 0L4 6.72v8.53c0 .14.11.25.25.25h11.5a.25.25 0 0 0 .25-.25V6.72Z"/></svg> {{ __('Email address') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus @if ($errors->has('email')) aria-invalid="true" @endif>
            @error('email')<p class="auth-error">{{ $message }}</p>@enderror
        </div>

        <button class="auth-submit" type="submit" data-login-submit>
            <span class="auth-spinner" aria-hidden="true" data-login-spinner hidden></span>
            <span>{{ __('Send reset link') }}</span>
            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3.5 10a.9.9 0 0 1 .9-.9h9.43L10.6 5.87a.9.9 0 1 1 1.27-1.27l4.77 4.77a.9.9 0 0 1 0 1.27l-4.77 4.77a.9.9 0 1 1-1.27-1.27l3.23-3.23H4.4a.9.9 0 0 1-.9-.9Z"/></svg>
        </button>
    </form>

    <p class="auth-back"><a class="auth-link" href="{{ route('login') }}">← {{ __('Back to sign in') }}</a></p>
@endsection
