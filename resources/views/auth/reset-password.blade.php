@extends('layouts.auth')
@section('title', __('Choose a new password'))

@section('card')
    <p class="auth-eyebrow">{{ __('NEW PASSWORD') }}</p>
    <h1 class="auth-title">{{ __('Choose a new password') }}</h1>
    <p class="auth-desc">{{ __('Use at least 8 characters. You will sign in with it right after.') }}</p>

    <form class="auth-form" method="POST" action="{{ route('password.update') }}" data-login-form>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="auth-field">
            <label for="email"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2.5 4.75A1.75 1.75 0 0 1 4.25 3h11.5a1.75 1.75 0 0 1 1.75 1.75v10.5A1.75 1.75 0 0 1 15.75 17H4.25a1.75 1.75 0 0 1-1.75-1.75V4.75Zm1.7.04 5.34 4.42a.72.72 0 0 0 .92 0l5.34-4.42H4.2Zm11.8 1.93-4.45 3.68a2.42 2.42 0 0 1-3.1 0L4 6.72v8.53c0 .14.11.25.25.25h11.5a.25.25 0 0 0 .25-.25V6.72Z"/></svg> {{ __('Email address') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required @if ($errors->has('email')) aria-invalid="true" @endif>
            @error('email')<p class="auth-error">{{ $message }}</p>@enderror
        </div>

        <div class="auth-field">
            <label for="password"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M6 7V5.75a4 4 0 1 1 8 0V7h.75A2.25 2.25 0 0 1 17 9.25v7A2.25 2.25 0 0 1 14.75 18h-9.5A2.25 2.25 0 0 1 3 16.25v-7A2.25 2.25 0 0 1 5.25 7H6Zm2 0h4V5.75a2 2 0 1 0-4 0V7Zm2 4a1.5 1.5 0 0 0-.75 2.8v1.45h1.5V13.8A1.5 1.5 0 0 0 10 11Z"/></svg> {{ __('New password') }}</label>
            <div class="auth-password">
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required autofocus @if ($errors->has('password')) aria-invalid="true" @endif>
                <button class="password-toggle" type="button" aria-label="{{ __('Show password') }}" data-label-show="{{ __('Show password') }}" data-label-hide="{{ __('Hide password') }}" aria-controls="password" aria-pressed="false" data-password-toggle>
                <svg class="eye-hidden" viewBox="0 0 20 20" aria-hidden="true"><path d="M2.1 2.1a.9.9 0 0 1 1.27 0l14.53 14.53a.9.9 0 0 1-1.27 1.27l-2.42-2.42A10.7 10.7 0 0 1 10 16.5c-4.47 0-7.69-3.1-9.21-5.67a1.62 1.62 0 0 1 0-1.66A14.4 14.4 0 0 1 4.2 5.39L2.1 3.37a.9.9 0 0 1 0-1.27Zm3.47 4.74a12.55 12.55 0 0 0-3.08 3.16.16.16 0 0 0 0 .17C3.77 12.28 6.4 14.7 10 14.7c.9 0 1.74-.18 2.52-.49l-1.65-1.65a3.1 3.1 0 0 1-4.2-4.2L5.57 7.26Zm4.15.35 3.08 3.08a3.1 3.1 0 0 0-3.08-3.08ZM10 3.5c4.47 0 7.69 3.1 9.21 5.67.36.61.36 1.37 0 1.98a14.6 14.6 0 0 1-1.65 2.2l-1.29-1.29c.54-.57 1.02-1.2 1.44-1.89a.16.16 0 0 0 0-.17C16.23 7.72 13.6 5.3 10 5.3c-.48 0-.95.05-1.4.14L7.12 3.96A10.3 10.3 0 0 1 10 3.5Z"/></svg>
                <svg class="eye-visible" viewBox="0 0 20 20" aria-hidden="true"><path d="M10 3.5c4.47 0 7.69 3.1 9.21 5.67a1.62 1.62 0 0 1 0 1.66C17.69 13.4 14.47 16.5 10 16.5s-7.69-3.1-9.21-5.67a1.62 1.62 0 0 1 0-1.66C2.31 6.6 5.53 3.5 10 3.5Zm0 1.8c-3.6 0-6.23 2.42-7.51 4.58a.16.16 0 0 0 0 .24C3.77 12.28 6.4 14.7 10 14.7s6.23-2.42 7.51-4.58a.16.16 0 0 0 0-.24C16.23 7.72 13.6 5.3 10 5.3ZM10 7a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm0 1.8a1.2 1.2 0 1 0 0 2.4 1.2 1.2 0 0 0 0-2.4Z"/></svg>
            </button>
            </div>
            @error('password')<p class="auth-error">{{ $message }}</p>@enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M6 7V5.75a4 4 0 1 1 8 0V7h.75A2.25 2.25 0 0 1 17 9.25v7A2.25 2.25 0 0 1 14.75 18h-9.5A2.25 2.25 0 0 1 3 16.25v-7A2.25 2.25 0 0 1 5.25 7H6Zm2 0h4V5.75a2 2 0 1 0-4 0V7Zm2 4a1.5 1.5 0 0 0-.75 2.8v1.45h1.5V13.8A1.5 1.5 0 0 0 10 11Z"/></svg> {{ __('Confirm new password') }}</label>
            <div class="auth-password">
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                <button class="password-toggle" type="button" aria-label="{{ __('Show password') }}" data-label-show="{{ __('Show password') }}" data-label-hide="{{ __('Hide password') }}" aria-controls="password_confirmation" aria-pressed="false" data-password-toggle>
                <svg class="eye-hidden" viewBox="0 0 20 20" aria-hidden="true"><path d="M2.1 2.1a.9.9 0 0 1 1.27 0l14.53 14.53a.9.9 0 0 1-1.27 1.27l-2.42-2.42A10.7 10.7 0 0 1 10 16.5c-4.47 0-7.69-3.1-9.21-5.67a1.62 1.62 0 0 1 0-1.66A14.4 14.4 0 0 1 4.2 5.39L2.1 3.37a.9.9 0 0 1 0-1.27Zm3.47 4.74a12.55 12.55 0 0 0-3.08 3.16.16.16 0 0 0 0 .17C3.77 12.28 6.4 14.7 10 14.7c.9 0 1.74-.18 2.52-.49l-1.65-1.65a3.1 3.1 0 0 1-4.2-4.2L5.57 7.26Zm4.15.35 3.08 3.08a3.1 3.1 0 0 0-3.08-3.08ZM10 3.5c4.47 0 7.69 3.1 9.21 5.67.36.61.36 1.37 0 1.98a14.6 14.6 0 0 1-1.65 2.2l-1.29-1.29c.54-.57 1.02-1.2 1.44-1.89a.16.16 0 0 0 0-.17C16.23 7.72 13.6 5.3 10 5.3c-.48 0-.95.05-1.4.14L7.12 3.96A10.3 10.3 0 0 1 10 3.5Z"/></svg>
                <svg class="eye-visible" viewBox="0 0 20 20" aria-hidden="true"><path d="M10 3.5c4.47 0 7.69 3.1 9.21 5.67a1.62 1.62 0 0 1 0 1.66C17.69 13.4 14.47 16.5 10 16.5s-7.69-3.1-9.21-5.67a1.62 1.62 0 0 1 0-1.66C2.31 6.6 5.53 3.5 10 3.5Zm0 1.8c-3.6 0-6.23 2.42-7.51 4.58a.16.16 0 0 0 0 .24C3.77 12.28 6.4 14.7 10 14.7s6.23-2.42 7.51-4.58a.16.16 0 0 0 0-.24C16.23 7.72 13.6 5.3 10 5.3ZM10 7a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm0 1.8a1.2 1.2 0 1 0 0 2.4 1.2 1.2 0 0 0 0-2.4Z"/></svg>
            </button>
            </div>
        </div>

        <button class="auth-submit" type="submit" data-login-submit>
            <span class="auth-spinner" aria-hidden="true" data-login-spinner hidden></span>
            <span>{{ __('Save new password') }}</span>
            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3.5 10a.9.9 0 0 1 .9-.9h9.43L10.6 5.87a.9.9 0 1 1 1.27-1.27l4.77 4.77a.9.9 0 0 1 0 1.27l-4.77 4.77a.9.9 0 1 1-1.27-1.27l3.23-3.23H4.4a.9.9 0 0 1-.9-.9Z"/></svg>
        </button>
    </form>

    <p class="auth-back"><a class="auth-link" href="{{ route('login') }}">← {{ __('Back to sign in') }}</a></p>
@endsection
