<?php

namespace Tests\Feature\Auth;

use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** A PIB with a valid ISO 7064 MOD 11,10 check digit. */
    private const VALID_PIB = '100002887';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function personalPayload(array $overrides = []): array
    {
        return array_merge([
            'name'                  => 'Test Korisnik',
            'email'                 => 'test@example.com',
            'password'              => 'Password1234',
            'password_confirmation' => 'Password1234',
        ], $overrides);
    }

    private function companyPayload(array $overrides = []): array
    {
        return array_merge($this->personalPayload([
            'name'  => 'Petar Petrović',
            'email' => 'firma@example.com',
        ]), [
            'account_type' => 'company',
            'company_name' => 'Prevoz Petrović d.o.o.',
            'pib'          => self::VALID_PIB,
            'maticni_broj' => '12345678',
            'address'      => 'Bulevar oslobođenja 1',
            'city'         => 'Novi Sad',
            'website'      => '',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered()
    {
        $this->get(route('register'))->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register'), $this->personalPayload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'test@example.com')->first();
        $this->assertSame('personal', $user->account_type);
        $this->assertFalse($user->hasVerifiedEmail());
    }

    public function test_registration_sends_verification_email_once_and_no_welcome_yet()
    {
        $this->post(route('register'), $this->personalPayload());

        Mail::assertSent(VerifyEmailMail::class, 1);
        Mail::assertSent(VerifyEmailMail::class, fn ($m) =>
            $m->hasTo('test@example.com') && str_contains($m->verifyUrl, '/verify-email/'));
        Mail::assertNotQueued(WelcomeMail::class);
    }

    public function test_email_is_stored_lowercase()
    {
        $this->post(route('register'), $this->personalPayload(['email' => ' Test@Example.COM ']));

        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }

    public function test_company_can_register()
    {
        $response = $this->post(route('register'), $this->companyPayload([
            'pib'     => '100 002 887',
            'website' => 'www.prevoz-petrovic.rs',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertAuthenticated();

        $user = User::where('email', 'firma@example.com')->firstOrFail();
        $this->assertSame('company', $user->account_type);
        $this->assertSame('prevoz-petrovic-doo', $user->slug);
        $this->assertDatabaseHas('company_profiles', [
            'user_id'      => $user->id,
            'company_name' => 'Prevoz Petrović d.o.o.',
            'pib'          => self::VALID_PIB,
            'maticni_broj' => '12345678',
            'city'         => 'Novi Sad',
            'website'      => 'https://www.prevoz-petrovic.rs',
        ]);
        Mail::assertSent(VerifyEmailMail::class, 1);
    }

    public function test_company_fields_are_required()
    {
        $this->post(route('register'), $this->companyPayload([
            'company_name' => '', 'pib' => '', 'maticni_broj' => '', 'address' => '', 'city' => '',
        ]))->assertSessionHasErrors(['company_name', 'pib', 'maticni_broj', 'address', 'city']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_company_errors_use_serbian_field_names()
    {
        $this->post(route('register'), $this->companyPayload(['company_name' => '']));

        $this->assertStringContainsString('Naziv firme', session('errors')->first('company_name'));
    }

    public function test_invalid_pib_is_rejected()
    {
        foreach (['abc', '12345678', '1234567890', '123456789'] as $pib) {
            $this->post(route('register'), $this->companyPayload(['pib' => $pib]))
                ->assertSessionHasErrors('pib');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_maticni_broj_is_rejected()
    {
        $this->post(route('register'), $this->companyPayload(['maticni_broj' => '1234']))
            ->assertSessionHasErrors('maticni_broj');
    }

    public function test_duplicate_pib_is_rejected()
    {
        $existing = User::factory()->create(['account_type' => 'company']);
        CompanyProfile::create([
            'user_id' => $existing->id, 'company_name' => 'Postojeća', 'pib' => self::VALID_PIB,
            'maticni_broj' => '87654321', 'address' => 'Ulica 1', 'city' => 'Beograd',
        ]);

        $this->post(route('register'), $this->companyPayload())
            ->assertSessionHasErrors('pib');
    }

    public function test_website_with_dangerous_scheme_is_rejected()
    {
        $this->post(route('register'), $this->companyPayload(['website' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('website');
    }

    public function test_symbols_only_company_name_is_rejected()
    {
        $this->post(route('register'), $this->companyPayload(['company_name' => '!!!!']))
            ->assertSessionHasErrors('company_name');
    }

    public function test_company_fields_are_ignored_for_personal_accounts()
    {
        $this->post(route('register'), $this->personalPayload(['pib' => 'garbage']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('company_profiles', 0);
    }

    public function test_validation_failures_do_not_lock_out_after_five_attempts()
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('register'), $this->personalPayload(['password' => 'slaba', 'password_confirmation' => 'slaba']))
                ->assertSessionHasErrors('password');
        }

        $this->post(route('register'), $this->personalPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verification.notice'));
    }

    public function test_successful_registrations_per_ip_are_capped()
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('register'), $this->personalPayload(['email' => "u{$i}@example.com"]))
                ->assertSessionHasNoErrors();
            auth()->logout();
        }

        $this->post(route('register'), $this->personalPayload(['email' => 'u6@example.com']))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'u6@example.com']);
    }
}
