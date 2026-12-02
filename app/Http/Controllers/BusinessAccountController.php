<?php

namespace App\Http\Controllers;

use App\Models\BusinessAccount;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    /**
     * Logo image of a business account (private disk, signed-in users only).
     */
    public function logo(BusinessAccount $businessAccount): StreamedResponse
    {
        $disk = Storage::disk(BusinessAccount::LOGO_DISK);
        $path = $businessAccount->logo_path;

        abort_unless($path && $disk->exists($path), 404);

        $mime = $disk->mimeType($path);

        // Only images. Never serve another file type from this route.
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, basename($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
