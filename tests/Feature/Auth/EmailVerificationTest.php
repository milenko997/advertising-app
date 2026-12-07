<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Models\Category;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered()
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified()
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect('/?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash()
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    private function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );
    }

    public function test_verifying_sends_welcome_email()
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->verificationUrl($user))
            ->assertSessionHas('success');

        Mail::assertQueued(WelcomeMail::class, fn ($m) => $m->hasTo($user->email));
    }

    public function test_verification_email_can_be_resent()
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo($user->email));
    }

    public function test_verification_mail_failure_does_not_break_resend()
    {
        $user = User::factory()->unverified()->create();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
    }

    public function test_unverified_user_cannot_post_ads()
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('advertisements.create'))
            ->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->post(route('advertisements.store'), [])
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_can_open_ad_form()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('advertisements.create'))->assertOk();
    }

    public function test_unverified_user_cannot_leave_review()
    {
        $user   = User::factory()->unverified()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $target), ['rating' => 5, 'comment' => 'Odlično'])
            ->assertRedirect(route('verification.notice'));
    }

    public function test_changing_email_requires_verifying_it_again()
    {
        Mail::fake();
        $user = User::factory()->create(['name' => 'Marko Marković', 'email' => 'stari@example.com']);

        $this->actingAs($user)->put(route('profile.update'), [
            'name'  => 'Marko Marković',
            'email' => 'novi@example.com',
            'email_current_password' => 'password',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('novi@example.com', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo('novi@example.com'));
    }

    public function test_saving_profile_without_email_change_keeps_verification()
    {
        Mail::fake();
        $user = User::factory()->create(['name' => 'Marko Marković', 'email' => 'Marko@Example.com']);

        $this->actingAs($user)->put(route('profile.update'), [
            'name'  => 'Marko Marković',
            'email' => 'marko@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Mail::assertNotSent(VerifyEmailMail::class);
    }

    public function test_verification_flag_is_shared_with_frontend()
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/')
            ->assertInertia(fn ($page) => $page->where('auth.user.email_verified', false));
    }
}
