<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BusinessAccount;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    /**
     * Branches of one business account (read-only).
     */
    public function index(BusinessAccount $businessAccount): Response
    {
        $branches = $businessAccount->branches()
            ->withCount('salesRevenues')
            ->orderBy('address')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Branch $branch) => [
                'id' => $branch->id,
                'address' => $branch->address,
                'is_active' => $branch->is_active,
                'sales_revenues_count' => $branch->sales_revenues_count,
            ]);

        return Inertia::render('Branches/Index', [
            'account' => [
                'id' => $businessAccount->id,
                'client_name' => $businessAccount->client_name,
                'business_name' => $businessAccount->business_name,
            ],
            'branches' => $branches,
        ]);
    }
}
