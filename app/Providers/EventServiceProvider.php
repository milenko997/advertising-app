<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * Registered => SendEmailVerificationNotification is NOT listed here:
     * Laravel 11's own event provider registers it already.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [];

    public function boot()
    {
        //
    }

    /**
     * The framework's event provider already attaches the verification listener.
     * Doing it again here made every new user receive the verification email twice.
     */
    protected function configureEmailVerification()
    {
        //
    }
}
