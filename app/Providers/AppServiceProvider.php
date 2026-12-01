<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Expired session or CSRF token (HTTP 419) on an Inertia request:
        // send the user to the login page with a clear message.
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            if ($response->statusCode() === 419 && $response->request->header('X-Inertia')) {
                return redirect()
                    ->route('login')
                    ->with('session_expired', true);
            }

            return null;
        });
    }
}
