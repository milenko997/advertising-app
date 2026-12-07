<?php

namespace App\Http\Controllers\Admin;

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
            ))
            ->latest()
            ->paginate(21);

        $customers = $paginator->getCollection()->map(fn ($u) => [
            'id'         => $u->id,
            'slug'       => $u->slug,
            'name'       => $u->name,
            'email'      => $u->email,
            'role'       => $u->role->value,
            'avatar'     => $u->avatar,
            'created_at' => $u->created_at->format('d.m.Y'),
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

        // role and email_verified_at are not mass-assignable, so set them explicitly
        // (User::create silently dropped 'role', turning new admins into customers).
        // Accounts created by an admin count as verified.
        $user = new User([
            'name'     => $validated['name'],
            'email'    => Str::lower($validated['email']),
            'password' => Hash::make($validated['password']),
            'phone'    => $validated['phone'] ?? null,
        ]);
        $user->forceFill([
            'role'              => UserRole::from($validated['role']),
            'email_verified_at' => now(),
        ])->save();

        // Never email the password itself: send a link to set one instead.
        try {
            $setPasswordUrl = url(route('password.reset', [
                'token' => \Illuminate\Support\Facades\Password::broker()->createToken($user),
                'email' => $user->email,
            ], false));

            Mail::to($user->email)->queue(new AdminCreatedAccountMail(
                $user->name,
                $user->email,
                $setPasswordUrl,
            ));
        } catch (\Throwable $e) { report($e); }

        return redirect()->route('admin.korisnici.index')->with('success', 'Korisnik je uspešno kreiran.');
    }

    public function edit(User $customer)
    {
        abort_if($customer->isSuperAdmin(), 403);
        abort_if($customer->role === UserRole::Admin && !auth()->user()->isSuperAdmin(), 403);

        return Inertia::render('Admin/Customers/Edit', [
            'customer' => [
                'id'     => $customer->id,
                'slug'   => $customer->slug,
                'name'   => $customer->name,
                'email'  => $customer->email,
                'role'   => $customer->role,
                'phone'  => $customer->phone,
                'avatar' => $customer->avatar,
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

        $customer->notify(new ProfileUpdatedByAdminNotification());

        try {
            Mail::to($customer->email)->queue(new ProfileUpdatedByAdminMail($customer->name));
        } catch (\Throwable $e) { report($e); }

        return redirect()->route('admin.korisnici.index')->with('success', 'Korisnik je uspešno ažuriran.');
    }

    public function destroy(User $customer): RedirectResponse
    {
        abort_if($customer->isSuperAdmin(), 403);
        abort_if($customer->role === UserRole::Admin && !auth()->user()->isSuperAdmin(), 403);

        DeleteUserDataJob::dispatch($customer->id, $customer->name, $customer->email, $customer->avatar);

        return redirect()->route('admin.korisnici.index')->with('success', 'Korisnik je uspešno obrisan.');
    }

    public function restore($id): RedirectResponse
    {
        $user = User::withTrashed()->with(['advertisements' => fn ($q) => $q->withTrashed()])->findOrFail($id);

        if ($user->trashed()) {
            $user->restore();

            foreach ($user->advertisements as $post) {
                if ($post->trashed()) {
                    $post->restore();
                }
            }

            return redirect()->back()->with('success', 'Korisnik i njegovi oglasi su uspešno vraćeni.');
        }

        return redirect()->back()->with('info', 'Korisnik nije obrisan.');
    }
}
