<?php

namespace App\Http\Controllers;

use App\Jobs\DeleteUserDataJob;
use App\Mail\EmailChangedMail;
use App\Mail\PasswordChangedMail;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function __construct(private ImageService $imageService) {}

    public function show()
    {
        $user = auth()->user()->load('companyProfile');

        $cp = $user->companyProfile;

        return Inertia::render('Profile/Show', [
            'user' => [
                'id'              => $user->id,
                'name'            => $user->name,
                'email'           => $user->email,
                'phone'           => $user->phone,
                'avatar'          => $user->avatar,
                'account_type'    => $user->account_type ?? 'personal',
                'company_profile' => $cp ? [
                    'company_name' => $cp->company_name,
                    'pib'          => $cp->pib,
                    'maticni_broj' => $cp->maticni_broj,
                    'address'      => $cp->address,
                    'city'         => $cp->city,
                    'website'      => $cp->website,
                ] : null,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $user        = auth()->user();
        $accountType = $request->input('account_type') === 'company' ? 'company' : 'personal';

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        if ($accountType === 'company') {
            $request->merge(CompanyProfile::normalizeInput($request->all()));
        }

        $rules = [
            'name'         => ['required', 'string', 'min:2', 'max:50', 'regex:/^[\pL\s\'\-]+$/u'],
            'email'        => 'required|email:rfc|max:255|unique:users,email,' . $user->id,
            'phone'        => ['nullable', 'regex:/^\+?[0-9][0-9 \-\(\)\.]{5,19}$/'],
            'avatar'       => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:1900|dimensions:max_width=8192,max_height=8192',
            'account_type' => ['sometimes', 'string', 'in:personal,company'],
        ];

        $companyMessages = [];
        if ($accountType === 'company') {
            $rules          += CompanyProfile::validationRules($user->id);
            $companyMessages = CompanyProfile::validationMessages();
        }

        // Case-insensitive: older accounts may have mixed-case emails stored.
        $emailChanged = $request->email !== Str::lower($user->email);

        // Changing the login email needs the password, so a hijacked session
        // can't move the account to another mailbox and take it over.
        if ($emailChanged) {
            $rules['current_password'] = ['required', 'string', 'current_password'];
        }

        $request->validate($rules, [
            'name.min'    => 'Ime mora imati najmanje 2 karaktera.',
            'name.max'    => 'Ime ne sme imati više od 50 karaktera.',
            'name.regex'  => 'Ime sme sadržati samo slova, razmake, crtice i apostrofe.',
            'email.email' => 'Unesite ispravnu email adresu.',
            'phone.regex' => 'Unesite ispravan broj telefona (cifre, razmaci, +, -, zagrade).',
            'current_password.required'         => 'Unesite trenutnu lozinku da biste promenili email adresu.',
            'current_password.current_password' => 'Trenutna lozinka nije ispravna.',
        ] + $companyMessages);

        $oldEmail = $user->email;

        $user->name         = $request->name;
        $user->email        = $request->email;
        $user->phone        = $request->phone;
        $user->account_type = $accountType;

        if ($request->hasFile('avatar')) {
            $this->imageService->delete($user->avatar);
            $user->avatar = $this->imageService->store($request->file('avatar'), 'avatars');
        }

        if ($request->boolean('remove_avatar') && !$request->hasFile('avatar')) {
            $this->imageService->delete($user->avatar);
            $user->avatar = null;
        }

        if ($emailChanged) {
            // The new address must be confirmed again before posting ads.
            $user->email_verified_at = null;
        }

        $user->save();

        if ($accountType === 'company') {
            $user->companyProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_name' => $request->company_name,
                    'pib'          => $request->pib,
                    'maticni_broj' => $request->maticni_broj,
                    'address'      => $request->address,
                    'city'         => $request->city,
                    'website'      => $request->website,
                ]
            );

            $user->slug = User::generateUniqueSlug($request->company_name, $user->id);
            $user->saveQuietly();
        }

        // Sent only now, so the emails greet a company by its new name.
        if ($emailChanged) {
            $user->unsetRelation('companyProfile');
            $user->sendEmailVerificationNotification();

            try {
                Mail::to($oldEmail)->queue(new EmailChangedMail($user->displayName(), $request->email));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', $emailChanged
            ? 'Profil je ažuriran. Poslali smo link za potvrdu na novu email adresu.'
            : 'Profil je uspešno ažuriran.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Trenutna lozinka nije ispravna.'])->withInput();
        }

        $user->update(['password' => Hash::make($request->password)]);

        try {
            Mail::to($user->email)->queue(new PasswordChangedMail($user->displayName()));
        } catch (\Throwable $e) { report($e); }

        return back()->with('password_success', 'Lozinka je uspešno promenjena.');
    }

    public function destroy(Request $request)
    {
        $request->validate(['password' => 'required|string']);

        $user = auth()->user();

        if (!Hash::check($request->password, $user->password)) {
            return back()->withErrors(['delete_password' => 'Lozinka nije ispravna.']);
        }

        $userId = $user->id;
        $name   = $user->displayName();
        $email  = $user->email;
        $avatar = $user->avatar;

        $user->delete();

        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DeleteUserDataJob::dispatch($userId, $name, $email, $avatar);

        return redirect('/')->with('success', 'Vaš nalog je trajno obrisan.');
    }
}
