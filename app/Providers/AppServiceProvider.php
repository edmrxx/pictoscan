<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        $this->forceHttpsInProduction();

        // AI invoice scan: per user, per minute and per day.
        RateLimiter::for('invoice-scan', function (Request $request) {
            $id = (string) $request->user()?->id;
            $limited = fn (string $message) => fn () => response()->json(['code' => 'rate_limited', 'message' => $message], 429);

            return [
                Limit::perMinute((int) config('invoice_scan.rate_per_minute'))
                    ->by('minute:'.$id)
                    ->response($limited('You scanned many invoices in a short time. Please wait a minute and try again.')),
                Limit::perDay((int) config('invoice_scan.rate_per_day'))
                    ->by('day:'.$id)
                    ->response($limited('You reached the daily scan limit. Please type the form by hand.')),
            ];
        });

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

    /**
     * In production, make all links https when APP_URL starts with https.
     * Local behavior does not change.
     */
    public function forceHttpsInProduction(): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
