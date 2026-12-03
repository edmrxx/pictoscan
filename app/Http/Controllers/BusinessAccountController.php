<?php

namespace App\Http\Controllers;

use App\Models\BusinessAccount;
use Inertia\Inertia;
use Inertia\Response;

class BusinessAccountController extends Controller
{
    /**
     * Business Accounts list (read-only).
     */
    public function index(): Response
    {
        $accounts = BusinessAccount::query()
            ->withCount('branches')
            ->orderBy('business_name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (BusinessAccount $account) => [
                'id' => $account->id,
                'client_name' => $account->client_name,
                'business_name' => $account->business_name,
                'logo_url' => $account->logoUrl(),
                'is_active' => $account->is_active,
                'branches_count' => $account->branches_count,
            ]);

        return Inertia::render('BusinessAccounts/Index', [
            'accounts' => $accounts,
        ]);
    }
}
