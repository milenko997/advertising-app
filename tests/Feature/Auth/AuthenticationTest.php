<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_unknown_email_and_wrong_password_get_the_same_error()
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => 'nobody@example.com', 'password' => 'password']);
        $unknownEmail = session('errors')->getBag('default')->toArray();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password']);
        $wrongPassword = session('errors')->getBag('default')->toArray();

        $this->assertSame($unknownEmail, $wrongPassword);
        $this->assertGuest();
    }

    public function test_login_is_case_insensitive_for_email()
    {
        User::factory()->create(['email' => 'korisnik@example.com']);

        $this->post(route('login'), ['email' => 'Korisnik@Example.com', 'password' => 'password']);

        $this->assertAuthenticated();
    }

    public function test_super_admin_is_redirected_to_admin_dashboard()
    {
        $user = User::factory()->create(['role' => 'super_admin']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_unverified_users_can_still_log_in()
    {
        $user = User::factory()->unverified()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticated();
    }
}
