<?php

use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust the reverse proxy (Coolify / Traefik), so Laravel sees HTTPS,
        // the real client IP and the real host. The proxy address is not
        // fixed in Coolify, so all addresses are trusted. This is safe ONLY
        // because the container port is not open to the internet: only
        // Traefik can reach it.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PREFIX
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'password.changed' => EnsurePasswordIsChanged::class,
        ]);

        // A guest who opens a protected page goes to the login page.
        // If the request came from the running app (Inertia), the session
        // has ended while the user worked, so tell the user why.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->header('X-Inertia')) {
                $request->session()->flash('session_expired', true);
            }

            return route('login');
        });

        $middleware->redirectUsersTo(fn () => route('business-accounts.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The 419 (expired session / CSRF) handler is registered with
        // Inertia::handleExceptionsUsing() in AppServiceProvider.
    })->create();
