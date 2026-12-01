<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the dashboard placeholder.
     */
    public function __invoke(Request $request): Response
    {
        $lastLogin = $request->user()->last_login_at;

        return Inertia::render('Dashboard', [
            'lastLoginAt' => $lastLogin
                ?->timezone(config('app.timezone'))
                ->format('M j, Y g:i A'),
        ]);
    }
}
