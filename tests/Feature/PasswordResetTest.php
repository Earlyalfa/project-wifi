<?php

namespace Tests\Feature;

use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    public function test_forgot_password_page_is_available_from_login(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(route('password.request'));

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa Password');
    }

    public function test_reset_page_accepts_token_and_email(): void
    {
        $this->get(route('password.reset', [
            'token' => 'sample-token',
            'email' => 'pelanggan@example.com',
        ]))
            ->assertOk()
            ->assertSee('Reset Password')
            ->assertSee('sample-token')
            ->assertSee('pelanggan@example.com');
    }
}
