<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('registracija', [RegisteredUserController::class, 'create'])
                ->name('register');

    Route::post('registracija', [RegisteredUserController::class, 'store'])
                ->middleware('throttle:register');

    Route::get('prijava', [AuthenticatedSessionController::class, 'create'])
                ->name('login');

    Route::post('prijava', [AuthenticatedSessionController::class, 'store'])
                ->middleware('throttle:login');

    Route::get('zaboravljena-lozinka', [PasswordResetLinkController::class, 'create'])
                ->name('password.request');

    Route::post('zaboravljena-lozinka', [PasswordResetLinkController::class, 'store'])
                ->middleware('throttle:password-reset')
                ->name('password.email');

    Route::get('resetovanje-lozinke/{token}', [NewPasswordController::class, 'create'])
                ->name('password.reset');

    Route::post('resetovanje-lozinke', [NewPasswordController::class, 'store'])
                ->middleware('throttle:6,1')
                ->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', [EmailVerificationPromptController::class, '__invoke'])
                ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
                ->middleware(['signed', 'throttle:6,1'])
                ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
                ->middleware('throttle:6,1')
                ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
                ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store'])
                ->middleware('throttle:6,1');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
                ->name('logout');
});
