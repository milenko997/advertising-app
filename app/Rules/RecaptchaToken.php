<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecaptchaToken implements ValidationRule
{
    /**
     * Run even when the token is missing or empty, so a bot cannot skip
     * verification simply by omitting the field.
     */
    public $implicit = true;

    public function __construct(private string $action = 'submit') {}

    /**
     * reCAPTCHA is enforced only when both keys are configured. With only the
     * secret set, the frontend would never get a token and every form would fail.
     */
    public static function enabled(): bool
    {
        return filled(config('services.recaptcha.site_key'))
            && filled(config('services.recaptcha.secret'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! static::enabled()) {
            return;
        }

        $message = 'Bezbednosna provera nije uspela. Osvežite stranicu i pokušajte ponovo.';

        if (! is_string($value) || $value === '') {
            $fail($message);
            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret'   => config('services.recaptcha.secret'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);
        } catch (\Throwable $e) {
            // Google is unreachable: do not lock real users out, but leave a trace.
            report($e);
            return;
        }

        $result = $response->json() ?? [];

        $ok = ! empty($result['success'])
            && ($result['score'] ?? 0) >= 0.5
            && ($result['action'] ?? $this->action) === $this->action;

        if (! $ok) {
            Log::info('reCAPTCHA rejected', [
                'action'      => $this->action,
                'score'       => $result['score'] ?? null,
                'error-codes' => $result['error-codes'] ?? null,
            ]);
            $fail($message);
        }
    }
}
