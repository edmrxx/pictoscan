<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    /**
     * Routes that stay open while the user must change the password.
     *
     * @var list<string>
     */
    protected array $except = [
        'password.change',
        'password.update',
        'logout',
    ];

    /**
     * Send the user to the Change Password page until the password is changed.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs(...$this->except)) {
            return redirect()
                ->route('password.change')
                ->with('warning', 'Change your password before you continue.');
        }

        return $next($request);
    }
}
