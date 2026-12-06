@extends('layouts.app')
@section('title', 'Notifications')
@section('crumb', 'Notifications')
@section('content')
<div class="page-head">
    <div><div class="eyebrow">{{ __('IN-APP') }}</div><h1 class="page-title">{{ __('Notifications') }}</h1><p class="sub">{{ __('Status changes, delays and exceptions on your shipments.') }}</p></div>
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn secondary" type="submit">{{ __('Mark all as read') }}</button></form>
</div>

<div class="card">
    @forelse ($notifications as $n)
        <div style="display:flex;justify-content:space-between;gap:16px;padding:14px 0;border-bottom:1px solid var(--color-line);{{ $n->isUnread() ? 'background:#FDF7F3;margin:0 -18px;padding-left:18px;padding-right:18px' : '' }}">
            <div>
                <strong>{{ __($n->title) }}</strong> @if ($n->isUnread())<span class="pill teal">{{ __('NEW') }}</span>@endif
                <p style="margin:5px 0" class="muted">{{ __($n->message) }}</p>
                <span class="muted small">{{ $n->created_at->diffForHumans() }}</span>
            </div>
            <form method="POST" action="{{ route('notifications.read', $n) }}">@csrf<button class="btn secondary small" type="submit">{{ $n->url ? __('Open') : __('Mark read') }}</button></form>
        </div>
    @empty
        <p class="muted">{{ __('You have no notifications.') }}</p>
    @endforelse
    {{ $notifications->links() }}
</div>
@endsection
