<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_guest_can_switch_the_login_page_to_indonesian_and_back(): void
    {
        $this->get('/login')->assertSee('Welcome back');

        $this->followingRedirects()->from('/login')->get('/language/id')->assertSee('Selamat datang kembali');
        $this->get('/login')->assertSee('Selamat datang kembali')->assertSee('lang="id"', false);

        $this->followingRedirects()->from('/login')->get('/language/en')->assertSee('Welcome back');
    }

    public function test_unknown_language_is_not_found(): void
    {
        $this->get('/language/xx')->assertNotFound();
    }

    public function test_language_is_saved_on_the_account_and_translates_the_workspace(): void
    {
        $user = $this->operator();

        $this->actingAs($user)->put('/preferences', ['locale' => 'id'])->assertRedirect('/preferences');
        $this->assertSame('id', $user->fresh()->locale);

        $this->actingAs($user->fresh())->get('/dashboard')->assertOk()->assertSee('Ringkasan pengiriman')->assertSee('Pengiriman per moda transportasi');
        $this->actingAs($user->fresh())->get('/shipments')->assertOk()->assertSee('Moda transportasi');
    }

    public function test_invalid_language_is_rejected(): void
    {
        $this->actingAs($this->operator())->put('/preferences', ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_validation_messages_follow_the_language(): void
    {
        $this->withSession(['locale' => 'id'])->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email' => 'Email wajib diisi.']);
    }
}
