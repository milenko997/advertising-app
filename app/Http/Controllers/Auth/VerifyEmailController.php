<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeMail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Mail;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended('/');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));

            try {
                Mail::to($user->email)->queue(new WelcomeMail($user->displayName()));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->intended('/?verified=1')
            ->with('success', 'Vaš email je potvrđen. Dobrodošli na Transporteri!');
    }
}
