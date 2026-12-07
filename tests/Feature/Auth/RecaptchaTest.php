<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private function enableRecaptcha(): void
    {
        config([
            'services.recaptcha.site_key' => 'site-key',
            'services.recaptcha.secret'   => 'secret-key',
        ]);
    }

    private function google(array $response): void
    {
        Http::fake(['www.google.com/recaptcha/*' => Http::response($response)]);
    }

    public function test_missing_token_is_rejected_when_recaptcha_is_enabled()
    {
        $this->enableRecaptcha();
        Http::fake();
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('recaptcha_token');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_valid_token_passes()
    {
        $this->enableRecaptcha();
        $this->google(['success' => true, 'score' => 0.9, 'action' => 'login']);
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'recaptcha_token' => 'tok'])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_low_score_is_rejected()
    {
        $this->enableRecaptcha();
        $this->google(['success' => true, 'score' => 0.1, 'action' => 'login']);
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'recaptcha_token' => 'tok'])
            ->assertSessionHasErrors('recaptcha_token');
    }

    public function test_token_for_another_action_is_rejected()
    {
        $this->enableRecaptcha();
        $this->google(['success' => true, 'score' => 0.9, 'action' => 'contact']);
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'recaptcha_token' => 'tok'])
            ->assertSessionHasErrors('recaptcha_token');
    }

    public function test_registration_requires_token_when_enabled()
    {
        $this->enableRecaptcha();
        Http::fake();

        $this->post(route('register'), [
            'name' => 'Test Korisnik', 'email' => 'a@example.com',
            'password' => 'Password1234', 'password_confirmation' => 'Password1234',
        ])->assertSessionHasErrors('recaptcha_token');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_not_enforced_when_only_secret_is_configured()
    {
        // Without a site key the frontend cannot get a token; forms must keep working.
        config(['services.recaptcha.site_key' => '', 'services.recaptcha.secret' => 'secret-key']);
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasNoErrors();
    }

    public function test_google_outage_does_not_lock_users_out()
    {
        $this->enableRecaptcha();
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'));
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'recaptcha_token' => 'tok'])
            ->assertSessionHasNoErrors();
    }

    public function test_production_csp_allows_recaptcha_and_analytics()
    {
        $this->app['env'] = 'production';

        $csp = $this->get(route('login'))->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('https://www.google.com', $csp);
        $this->assertStringContainsString('https://www.gstatic.com', $csp);
        $this->assertStringContainsString('https://www.googletagmanager.com', $csp);
        $this->assertMatchesRegularExpression('/frame-src[^;]*https:\/\/www\.google\.com/', $csp);
    }

    public function test_every_script_tag_carries_the_csp_nonce_in_production()
    {
        $this->app['env'] = 'production';
        config(['services.recaptcha.site_key' => 'site-key', 'services.google_analytics.id' => 'G-TEST']);

        $response = $this->get(route('login'));
        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $m);
        $nonce = $m[1];

        preg_match_all('/<script\\b[^>]*>/i', $response->getContent(), $tags);
        $this->assertNotEmpty($tags[0]);
        foreach ($tags[0] as $tag) {
            // Module scripts from our own origin are allowed by 'self';
            // JSON data blocks (Inertia page props, JSON-LD) are never executed.
            if (str_contains($tag, 'type="module"') || preg_match('/type="application\/(ld\+)?json"/', $tag)) {
                continue;
            }
            $this->assertStringContainsString('nonce="' . $nonce . '"', $tag, $tag);
        }
    }
}
