<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

/** "Forgot password": request a reset link, then choose a new password. */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $devLink = null;
        $mailFailed = false;

        Password::sendResetLink($data, function (User $user, string $token) use (&$devLink, &$mailFailed) {
            // With MAIL_MAILER=log (default on a student laptop) nothing is delivered, so the link is
            // shown on the page instead. In production with real SMTP the link is only e-mailed.
            if (in_array(config('mail.default'), ['log', 'array'], true) && ! app()->isProduction()) {
                $devLink = route('password.reset', ['token' => $token, 'email' => $user->email]);
            }

            try {
                $user->sendPasswordResetNotification($token);
            } catch (Throwable $e) {
                Log::error('Password reset e-mail failed: ' . $e->getMessage());
                $mailFailed = true;
            }
        });

        if ($mailFailed && ! $devLink) {
            return back()->withInput()->withErrors(['email' => __('The e-mail could not be sent. Check the mail settings in the .env file.')]);
        }

        // Same answer whether or not the address exists, so the form cannot be used to discover accounts.
        return back()->with('status', __('If that e-mail address is registered, a password reset link has been sent.'))
            ->with('dev_reset_url', $devLink);
    }

    public function reset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) use ($audit) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $audit->record('PASSWORD_RESET', 'User', $user->id, ['via' => 'forgot_password'], $user);
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __('This password reset link is invalid or has expired.')]);
        }

        return redirect()->route('login')->with('status', __('Your password has been changed. You can sign in now.'));
    }
}
