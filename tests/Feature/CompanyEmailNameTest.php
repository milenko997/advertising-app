<?php

namespace Tests\Feature;

use App\Mail\PasswordChangedMail;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Emails address company accounts by the company name, not the contact person. */
class CompanyEmailNameTest extends TestCase
{
    use RefreshDatabase;

    private function company(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge(['name' => 'Petar Petrović', 'account_type' => 'company'], $attrs));
        CompanyProfile::create([
            'user_id' => $user->id, 'company_name' => 'Prevoz Petrović d.o.o.', 'pib' => '100002887',
            'maticni_broj' => '12345678', 'address' => 'Bulevar 1', 'city' => 'Novi Sad',
        ]);

        return $user->fresh();
    }

    public function test_display_name_is_company_name_for_companies_and_name_otherwise(): void
    {
        $this->assertSame('Prevoz Petrović d.o.o.', $this->company()->displayName());
        $this->assertSame('Marko Marković', User::factory()->create(['name' => 'Marko Marković'])->displayName());

        // Company account without a profile falls back to the person's name.
        $this->assertSame('Ana Anić', User::factory()->create(['name' => 'Ana Anić', 'account_type' => 'company'])->displayName());
    }

    public function test_company_registration_verification_mail_uses_company_name(): void
    {
        Mail::fake();

        $this->post(route('register'), [
            'account_type' => 'company', 'name' => 'Petar Petrović', 'email' => 'firma@example.com',
            'company_name' => 'Prevoz Petrović d.o.o.', 'pib' => '100002887', 'maticni_broj' => '12345678',
            'address' => 'Bulevar 1', 'city' => 'Novi Sad',
            'password' => 'Password1234', 'password_confirmation' => 'Password1234',
        ])->assertSessionHasNoErrors();

        Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $mail) {
            return $mail->displayName === 'Prevoz Petrović d.o.o.'
                && str_contains($mail->render(), 'Prevoz Petrović d.o.o.');
        });
    }

    public function test_welcome_mail_after_verification_uses_company_name(): void
    {
        Mail::fake();
        $user = $this->company(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url);

        Mail::assertQueued(WelcomeMail::class, fn ($m) => $m->displayName === 'Prevoz Petrović d.o.o.');
    }

    public function test_password_reset_and_changed_mails_use_company_name(): void
    {
        Mail::fake();
        $user = $this->company();

        $this->post(route('password.email'), ['email' => $user->email]);
        Mail::assertQueued(ResetPasswordMail::class, fn ($m) => $m->displayName === 'Prevoz Petrović d.o.o.');

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password', 'password' => 'NovaLozinka123', 'password_confirmation' => 'NovaLozinka123',
        ]);
        Mail::assertQueued(PasswordChangedMail::class, fn ($m) => $m->displayName === 'Prevoz Petrović d.o.o.');
    }

    public function test_renaming_company_and_changing_email_greets_with_new_name(): void
    {
        Mail::fake();
        $user = $this->company();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Petar Petrović', 'email' => 'novi@example.com', 'current_password' => 'password',
            'account_type' => 'company', 'company_name' => 'Novi Prevoz d.o.o.', 'pib' => '100002887',
            'maticni_broj' => '12345678', 'address' => 'Bulevar 1', 'city' => 'Novi Sad',
        ])->assertSessionHasNoErrors();

        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->displayName === 'Novi Prevoz d.o.o.');
        Mail::assertQueued(\App\Mail\EmailChangedMail::class, fn ($m) => $m->displayName === 'Novi Prevoz d.o.o.');
    }
}
