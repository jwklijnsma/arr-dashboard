<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_without_users_everything_goes_to_setup(): void
    {
        $this->get('/')->assertRedirect('/setup');
        $this->get('/login')->assertRedirect('/setup');
        $this->get('/setup')->assertOk()->assertSee('arr-dashboard');
    }

    public function test_setup_creates_the_first_user_once(): void
    {
        $this->post('/setup', ['username' => 'admin', 'password' => 'long-enough-pw', 'password_confirmation' => 'long-enough-pw'])
            ->assertRedirect('/instances');
        $this->assertAuthenticated();
        $this->assertSame(1, User::count());

        auth()->logout();
        $this->post('/setup', ['username' => 'evil', 'password' => 'long-enough-pw', 'password_confirmation' => 'long-enough-pw'])
            ->assertForbidden();
        $this->assertSame(1, User::count());
    }

    public function test_setup_rejects_short_passwords(): void
    {
        $this->post('/setup', ['username' => 'admin', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_login_and_logout(): void
    {
        User::factory()->create(['username' => 'jan', 'password' => 'password-123']);
        $this->get('/')->assertRedirect('/login');
        $this->post('/login', ['username' => 'jan', 'password' => 'wrong'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->post('/login', ['username' => 'jan', 'password' => 'password-123'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_language_switch(): void
    {
        User::factory()->create();
        $this->get('/lang/fy')->assertRedirect();
        $this->get('/login')->assertSee('Oanmelde');
        $this->get('/lang/xx')->assertNotFound();
    }
}
