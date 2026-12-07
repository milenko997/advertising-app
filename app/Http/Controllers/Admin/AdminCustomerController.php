<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCustomerRequest;
use App\Jobs\DeleteUserDataJob;
use App\Mail\AdminCreatedAccountMail;
use App\Mail\ProfileUpdatedByAdminMail;
use App\Models\User;
use App\Notifications\ProfileUpdatedByAdminNotification;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AdminCustomerController extends Controller
{
    use \App\Http\Controllers\Concerns\HasPagination;
    public function __construct(private ImageService $imageService) {}

    public function index(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search', '');

        $isSuperAdmin = auth()->user()->isSuperAdmin();

        $paginator = User::when($isSuperAdmin,
                fn ($q) => $q->whereIn('role', [UserRole::Customer, UserRole::Admin]),
                fn ($q) => $q->where('role', UserRole::Customer)
            )
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhereHas('companyProfile', fn ($q) => $q
                    ->where('company_name', 'like', "%{$search}%")
                    ->orWhere('pib', 'like', "%{$search}%"))
            ))
            ->with('companyProfile')
            ->latest()
            ->paginate(21);

        $customers = $paginator->getCollection()->map(fn ($u) => [
            'id'           => $u->id,
            'slug'         => $u->slug,
            'name'         => $u->name,
            'email'        => $u->email,
            'role'         => $u->role->value,
            'avatar'       => $u->avatar,
            'created_at'   => $u->created_at->format('d.m.Y'),
            'company_name' => $u->isCompany() ? $u->companyProfile?->company_name : null,
            'company_verified' => $u->isVerifiedCompany(),
        ])->values();

        if ($request->ajax() && !$request->hasHeader('X-Inertia')) {
            return response()->json([
                'customers' => $customers,
                'hasMore'   => $paginator->hasMorePages(),
                'search'    => $search,
            ]);
        }

        return Inertia::render('Admin/Customers/Index', [
            'customers' => $this->paginationData($paginator, $customers->values()->all()),
            'search'    => $search,
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Customers/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role'     => 'required|in:admin,customer',
            'phone'    => ['nullable', 'regex:/^\+?[0-9][0-9 \-\(\)\.]{5,19}$/'],
        ]);

        abort_if($validated['role'] === 'admin' && !auth()->user()->isSuperAdmin(), 403);

        // Accounts created by an admin count as verified (no verification email).
        $user = User::forceCreate([
            'name'              => $validated['name'],
            'email'             => Str::lower($validated['email']),
            'password'          => Hash::make($validated['password']),
            'role'              => UserRole::from($validated['role']),
            'phone'             => $validated['phone'] ?? null,
            'email_verified_at' => now(),
        ]);

        AdminAction::record('user_created', "Korisnik {$user->name} ({$user->email}), uloga {$user->role->value}");

        try {
            // Never put the password in the email (or the queued job); send a set-password link instead.
            Mail::to($user->email)->queue(new AdminCreatedAccountMail(
                $user->displayName(),
                $user->email,
                url(route('password.reset', [
                    'token' => PasswordBroker::createToken($user),
                    'email' => $user->email,
                ], false)),
            ));
        } catch (\Throwable $e) { report($e); }

        return redirect()->route('admin.korisnici.index')->with('success', 'Korisnik je uspešno kreiran.');
    }

    public function edit(User $customer)
    {
        abort_if($customer->isSuperAdmin(), 403);
        abort_if($customer->role === UserRole::Admin && !auth()->user()->isSuperAdmin(), 403);

        $cp = $customer->isCompany() ? $customer->companyProfile : null;

        return Inertia::render('Admin/Customers/Edit', [
            'customer' => [
                'id'     => $customer->id,
                'slug'   => $customer->slug,
                'name'   => $customer->name,
                'email'  => $customer->email,
                'role'   => $customer->role,
                'phone'  => $customer->phone,
                'avatar' => $customer->avatar,
                'company' => $cp ? [
                    'company_name' => $cp->company_name,
                    'pib'          => $cp->pib,
                    'maticni_broj' => $cp->maticni_broj,
                    'address'      => $cp->address,
                    'city'         => $cp->city,
                    'website'      => $cp->website,
                    'verified_at'  => $cp->verified_at?->format('d.m.Y'),
                ] : null,
            ],
        ]);
    }

    public function update(UpdateCustomerRequest $request, User $customer): RedirectResponse
    {
        abort_if($customer->isSuperAdmin(), 403);
        abort_if($customer->role === UserRole::Admin && !auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validated();
        $customer->name  = $validated['name'];
        $customer->email = $validated['email'];
        $customer->phone = $validated['phone'] ?? null;

        if ($request->hasFile('avatar')) {
            $this->imageService->delete($customer->avatar);
            $customer->avatar = $this->imageService->store($request->file('avatar'), 'avatars');
        }

        if ($request->boolean('remove_avatar') && !$request->hasFile('avatar')) {
            $this->imageService->delete($customer->avatar);
            $customer->avatar = null;
        }

        if (auth()->user()->isSuperAdmin()) {
            $customer->role = UserRole::from($validated['role']);
        }
        $customer->save();

        AdminAction::record('user_updated', "Korisnik {$customer->name} ({$customer->email})");

        $customer->notify(new ProfileUpdatedByAdminNotification());

        try {
            Mail::to($customer->email)->queue(new ProfileUpdatedByAdminMail($customer->displayName()));
        } catch (\Throwable $e) { report($e); }

        return redirect()->route('admin.korisnici.index')->with('success', 'Korisnik je uspešno ažuriran.');
    }

    /**
     * Grant or remove the "Verifikovana firma" badge. The admin checks the
     * company name, PIB and matični broj in the APR register first; changing
     * any of those later removes the badge again (see CompanyProfile).
     */
    public function toggleCompanyVerification(User $customer): RedirectResponse
    {
        abort_if($customer->isSuperAdmin(), 403);
        abort_if($customer->role === UserRole::Admin && !auth()->user()->isSuperAdmin(), 403);

        $profile = $customer->isCompany() ? $customer->companyProfile : null;
        abort_if(! $profile, 422, 'Korisnik nije registrovan kao firma.');

        $verifying = ! $profile->isVerified();
        $profile->verified_at = $verifying ? now() : null;
        $profile->save();

        AdminAction::record(
            $verifying ? 'company_verified' : 'company_unverified',
            "Firma {$profile->company_name} (PIB {$profile->pib}), korisnik {$customer->email}"
        );

        return back()->with('success', $verifying
            ? 'Firma je označena kao verifikovana.'
            : 'Verifikacija firme je uklonjena.');
    }

    public function destroy(User $customer): RedirectResponse
    {
        abort_if($customer->isSuperAdmin(), 403);
        abort_if($customer->role === UserRole::Admin && !auth()->user()->isSuperAdmin(), 403);

        // Disable the account right away; the job purges the data whenever the queue gets to it.
        $customer->delete();

        AdminAction::record('user_deleted', "Korisnik {$customer->name} ({$customer->email})");

        DeleteUserDataJob::dispatch($customer->id, $customer->displayName(), $customer->email, $customer->avatar);

        return redirect()->route('admin.korisnici.index')->with('success', 'Korisnik je uspešno obrisan.');
    }
}
