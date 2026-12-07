<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\GeneratesSlug;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, GeneratesSlug, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'slug',
        'phone',
        'avatar',
        'account_type',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (User $user) {
            $user->slug = static::generateUniqueSlug($user->name);
        });

        static::updating(function (User $user) {
            if ($user->account_type === 'company') return;
            if ($user->isDirty('name')) {
                $user->slug = static::generateUniqueSlug($user->name, $user->id);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'role'              => UserRole::class,
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin || $this->role === UserRole::SuperAdmin;
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer;
    }

    public function advertisements()
    {
        return $this->hasMany(\App\Models\Advertisement::class);
    }

    public function favorites()
    {
        return $this->hasMany(\App\Models\Favorite::class);
    }

    public function companyProfile()
    {
        return $this->hasOne(CompanyProfile::class);
    }

    public function isCompany(): bool
    {
        return $this->account_type === 'company';
    }

    /** A company account an admin has checked against the APR register. */
    public function isVerifiedCompany(): bool
    {
        return $this->isCompany() && (bool) $this->companyProfile?->isVerified();
    }

    /**
     * Name to address the user by in emails: the company name for company
     * accounts, the person's name otherwise.
     */
    public function displayName(): string
    {
        if ($this->isCompany() && filled($this->companyProfile?->company_name)) {
            return $this->companyProfile->company_name;
        }

        return $this->name;
    }

    /**
     * Send the Serbian verification email instead of Laravel's default
     * English notification. Failures are reported, not thrown, so a mail
     * outage never breaks registration; the user can resend from /verify-email.
     */
    public function sendEmailVerificationNotification(): void
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id'   => $this->getKey(),
                'hash' => sha1($this->getEmailForVerification()),
            ]
        );

        try {
            Mail::to($this->email)->send(new VerifyEmailMail($this->displayName(), $url));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Queued (sent immediately while QUEUE_CONNECTION=sync). A transport error
     * thrown here is turned into a form error by PasswordResetLinkController.
     */
    public function sendPasswordResetNotification($token): void
    {
        $url = url(route('password.reset', [
            'token' => $token,
            'email' => $this->getEmailForPasswordReset(),
        ], false));

        Mail::to($this->email)->queue(new ResetPasswordMail($this->displayName(), $url));
    }
}
