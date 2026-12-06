<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_user_can_log_in_with_valid_credentials(): void
    {
        $user = $this->makeUser(User::ROLE_OPERATOR, ['email' => 'op@test.local', 'password' => 'secret-pass']);

        $this->post('/login', ['email' => 'op@test.local', 'password' => 'secret-pass'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $this->makeUser(User::ROLE_OPERATOR, ['email' => 'op@test.local', 'password' => 'secret-pass']);

        $this->from('/login')->post('/login', ['email' => 'op@test.local', 'password' => 'wrong'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/shipments', '/exceptions', '/notifications', '/carriers'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs($this->customer())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
