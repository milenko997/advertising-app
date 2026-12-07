<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Rules\RecaptchaToken;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RegisteredUserController extends Controller
{
    /** Successfully created accounts allowed per IP per hour. */
    private const MAX_ACCOUNTS_PER_HOUR = 5;

    public function create()
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request)
    {
        $accountType = $request->input('account_type') === 'company' ? 'company' : 'personal';

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        if ($accountType === 'company') {
            $request->merge(CompanyProfile::normalizeInput($request->all()));
        }

        $rules = [
            'name'            => ['required', 'string', 'min:2', 'max:50', 'regex:/^[\pL\s\'\-]+$/u'],
            'email'           => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password'        => ['required', 'confirmed', Rules\Password::defaults()],
            'account_type'    => ['sometimes', 'string', 'in:personal,company'],
            'recaptcha_token' => ['nullable', new RecaptchaToken('register')],
        ];

        $messages = [
            'name.regex'   => 'Ime sme sadržati samo slova, razmake, crtice i apostrofe.',
            'email.unique' => 'Nalog sa ovom email adresom već postoji. Prijavite se ili resetujte lozinku.',
        ];

        if ($accountType === 'company') {
            $rules    += CompanyProfile::validationRules();
            $messages += CompanyProfile::validationMessages();
        }

        $validated = $request->validate($rules, $messages);

        $limiterKey = 'register-success:' . $request->ip();
        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_ACCOUNTS_PER_HOUR)) {
            throw ValidationException::withMessages([
                'email' => 'Sa ove mreže je napravljeno previše naloga. Pokušajte ponovo kasnije.',
            ]);
        }

        $user = DB::transaction(function () use ($validated, $accountType) {
            $user = User::create([
                'name'         => trim($validated['name']),
                'email'        => $validated['email'],
                'password'     => Hash::make($validated['password']),
                'account_type' => $accountType,
            ]);

            if ($accountType === 'company') {
                $user->companyProfile()->create([
                    'company_name' => $validated['company_name'],
                    'pib'          => $validated['pib'],
                    'maticni_broj' => $validated['maticni_broj'],
                    'address'      => $validated['address'],
                    'city'         => $validated['city'],
                    'website'      => $validated['website'] ?? null,
                ]);

                $user->slug = User::generateUniqueSlug($validated['company_name'], $user->id);
                $user->saveQuietly();
            }

            return $user;
        });

        RateLimiter::hit($limiterKey, 3600);

        // Sends the verification email (User implements MustVerifyEmail).
        // The welcome email follows once the address is verified.
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
