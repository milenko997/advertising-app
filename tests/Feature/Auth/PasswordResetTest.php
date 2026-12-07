<?php

namespace Tests\Feature\Auth;

use App\Mail\PasswordChangedMail;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function requestResetUrl(User $user): string
    {
        $url = null;

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasNoErrors();

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user, &$url) {
            $url = $mail->resetUrl;
            return $mail->hasTo($user->email);
        });

        return $url;
    }

    private function tokenFrom(string $url): string
    {
        preg_match('#resetovanje-lozinke/([^?]+)#', $url, $m);
        return $m[1];
    }

    public function test_reset_password_link_screen_can_be_rendered()
    {
        $this->get(route('password.request'))->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested()
    {
        Mail::fake();
        $user = User::factory()->create();

        $url = $this->requestResetUrl($user);

        $this->assertStringContainsString('/resetovanje-lozinke/', $url);
    }

    public function test_reset_link_request_is_case_insensitive()
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'korisnik@example.com']);

        $this->post(route('password.email'), ['email' => '  Korisnik@Example.COM '])
            ->assertSessionHasNoErrors();

        Mail::assertSent(ResetPasswordMail::class, fn ($m) => $m->hasTo($user->email));
    }

    public function test_reset_password_screen_can_be_rendered()
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->get($this->requestResetUrl($user))->assertStatus(200);
    }

    public function test_password_can_be_reset_with_valid_token()
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();

        $token = $this->tokenFrom($this->requestResetUrl($user));

        $this->post(route('password.update'), [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'NovaLozinka123',
            'password_confirmation' => 'NovaLozinka123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('NovaLozinka123', $user->password));
        // Opening the link from the inbox proves ownership of the address.
        $this->assertTrue($user->hasVerifiedEmail());
        Mail::assertQueued(PasswordChangedMail::class);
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
