@extends('layouts.app')
@section('title', 'Users')
@section('crumb', 'Users')
@section('content')
<div class="page-head">
    <div><div class="eyebrow">{{ __('ADMINISTRATION') }}</div><h1 class="page-title">{{ __('Users') }}</h1><p class="sub">{{ __('Manage accounts and their roles: admin, operator and customer.') }}</p></div>
</div>

<div class="card" style="margin-bottom:16px">
    <h2 class="section-title">{{ __('Add a user') }}</h2>
    <form method="POST" action="{{ route('users.store') }}">
        @csrf
        <div class="form-grid">
            <div class="field"><label>{{ __('Name') }}</label><input name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label>{{ __('Email') }}</label><input type="email" name="email" value="{{ old('email') }}" required></div>
            <div class="field"><label>{{ __('Role') }}</label>
                <select name="role">@foreach (\App\Models\User::ROLES as $role)<option value="{{ $role }}" @selected(old('role', 'customer') === $role)>{{ __(ucfirst($role)) }}</option>@endforeach</select>
            </div>
            <div class="field"><label>{{ __('Password (min. 8 characters)') }}</label><input type="password" name="password" required></div>
        </div>
        <button class="btn" type="submit">＋ {{ __('Create user') }}</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Created') }}</th><th>{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td><strong>{{ $u->name }}</strong></td>
                    <td>{{ $u->email }}</td>
                    <td><span class="pill {{ $u->isAdmin() ? 'red' : ($u->isOperator() ? 'blue' : '') }}">{{ __(strtoupper($u->role)) }}</span></td>
                    <td>{{ $u->created_at?->translatedFormat('d M Y') }}</td>
                    <td>
                        <details><summary class="ref">{{ __('Edit') }}</summary>
                            <form method="POST" action="{{ route('users.update', $u) }}" class="edit-box">
                                @csrf @method('PUT')
                                <input name="name" value="{{ $u->name }}" required>
                                <select name="role">@foreach (\App\Models\User::ROLES as $role)<option value="{{ $role }}" @selected($u->role === $role)>{{ __(ucfirst($role)) }}</option>@endforeach</select>
                                <input type="password" name="password" placeholder="{{ __('New password (optional)') }}">
                                <button class="btn secondary small" type="submit">{{ __('Save changes') }}</button>
                            </form>
                        </details>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Delete this user?')">@csrf @method('DELETE')<button class="text-action" type="submit">{{ __('Delete') }}</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
@endsection
