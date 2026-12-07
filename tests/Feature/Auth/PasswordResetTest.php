<?php

namespace Tests\Feature\Auth;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered()
    {
        $response = $this->get(route('password.request'));

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested()
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Mail::assertQueued(ResetPasswordMail::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_reset_password_screen_can_be_rendered()
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        $token = $this->queuedResetToken();

        $this->get(route('password.reset', ['token' => $token]))->assertStatus(200);
    }

    public function test_password_can_be_reset_with_valid_token()
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        $response = $this->post(route('password.update'), [
            'token' => $this->queuedResetToken(),
            'email' => $user->email,
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_reset_link_request_does_not_reveal_unknown_emails()
    {
        Mail::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        Mail::assertNothingQueued();
    }

    private function queuedResetToken(): string
    {
        $mail = Mail::queued(ResetPasswordMail::class)->first();

        $this->assertNotNull($mail, 'ResetPasswordMail was not queued.');

        return basename(parse_url($mail->resetUrl, PHP_URL_PATH));
    }

    public function test_reset_link_request_is_case_insensitive()
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'korisnik@example.com']);

        $this->post(route('password.email'), ['email' => '  Korisnik@Example.COM '])
            ->assertSessionHasNoErrors();

        Mail::assertQueued(ResetPasswordMail::class, fn ($m) => $m->hasTo($user->email));
    }

    public function test_resetting_password_verifies_the_email()
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();

        $this->post(route('password.email'), ['email' => $user->email]);
        $mail  = Mail::queued(ResetPasswordMail::class)->first();
        $token = basename(parse_url($mail->resetUrl, PHP_URL_PATH));

        $this->post(route('password.update'), [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'NovaLozinka123',
            'password_confirmation' => 'NovaLozinka123',
        ])->assertSessionHasNoErrors();

        // Opening the link from the inbox proves ownership of the address.
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_mail_failure_shows_error_instead_of_500()
    {
        User::factory()->create(['email' => 'u@example.com']);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->post(route('password.email'), ['email' => 'u@example.com'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
    }
}
