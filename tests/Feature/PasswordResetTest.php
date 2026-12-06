<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_forgot_password_page_and_login_link_are_available(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('password.request'), false);
        $this->get('/forgot-password')->assertOk()->assertSee('Send reset link');
    }

    public function test_reset_link_is_sent_to_a_registered_email(): void
    {
        Notification::fake();
        $user = $this->customer();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_answer_and_nothing_is_sent(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertSessionHas('status')->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_password_can_be_changed_with_a_valid_token(): void
    {
        $user = $this->customer();
        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email={$user->email}")->assertOk();
        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'new-secret-123', 'password_confirmation' => 'new-secret-123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'PASSWORD_RESET', 'entity_id' => $user->id]);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = $this->customer();

        $this->post('/reset-password', [
            'token' => 'wrong', 'email' => $user->email, 'password' => 'new-secret-123', 'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasErrors('email');
    }

    public function test_short_password_is_rejected(): void
    {
        $user = $this->customer();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');
    }
}
