<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $request->user();
        $user->password = Hash::make($data['password']);
        $user->save();

        $audit->record('PASSWORD_CHANGED', 'User', $user->id, ['email' => $user->email], $user);

        return back()->with('success', __('cargotrace.profile.password_updated'));
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'locale' => ['required', Rule::in(SetLocale::SUPPORTED)],
        ]);

        $user = $request->user();
        $user->name = $data['name'];
        $user->locale = $data['locale'];
        $user->save();

        if ($request->hasSession()) {
            $request->session()->put('locale', $data['locale']);
        }

        return back()
            ->withCookie(cookie('cargotrace_locale', $data['locale'], 60 * 24 * 365))
            ->with('success', __('cargotrace.profile.preferences_updated'));
    }
}
