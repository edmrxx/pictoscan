<?php

namespace Tests\Feature;

use App\Models\BusinessAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BusinessAccountLogoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(BusinessAccount::LOGO_DISK);
        $this->user = User::factory()->create(['must_change_password' => false]);
    }

    private function accountWithLogo(): BusinessAccount
    {
        $path = UploadedFile::fake()->image('logo.png', 64, 64)->storeAs('business-logos', 'acme.png', BusinessAccount::LOGO_DISK);

        return BusinessAccount::create([
            'client_name' => 'Acme Corp',
            'business_name' => 'Acme',
            'logo_path' => $path,
            'is_active' => true,
        ]);
    }

    public function test_home_opens_business_accounts(): void
    {
        $this->actingAs($this->user)->get(route('home'))->assertRedirect(route('business-accounts.index'));
    }

    public function test_list_sends_the_logo_url_or_null(): void
    {
        $withLogo = $this->accountWithLogo();
        BusinessAccount::create(['client_name' => 'Zed Inc', 'business_name' => 'Zed', 'is_active' => true]);

        $this->actingAs($this->user)
            ->get(route('business-accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BusinessAccounts/Index')
                ->where('accounts.data.0.business_name', 'Acme')
                ->where('accounts.data.0.logo_url', $withLogo->logoUrl())
                ->where('accounts.data.1.logo_url', null)
                ->missing('accounts.data.0.logo_path'));
    }

    public function test_signed_in_user_gets_the_logo_image(): void
    {
        $account = $this->accountWithLogo();

        $response = $this->actingAs($this->user)->get(route('business-accounts.logo', $account));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_guest_cannot_get_the_logo(): void
    {
        $account = $this->accountWithLogo();

        $this->get(route('business-accounts.logo', $account))->assertRedirect(route('login'));
    }

    public function test_missing_logo_or_non_image_file_returns_404(): void
    {
        $none = BusinessAccount::create(['client_name' => 'No Logo', 'business_name' => 'No Logo', 'is_active' => true]);
        $this->actingAs($this->user)->get(route('business-accounts.logo', $none))->assertNotFound();

        Storage::disk(BusinessAccount::LOGO_DISK)->put('business-logos/evil.html', '<script>alert(1)</script>');
        $html = BusinessAccount::create([
            'client_name' => 'Evil',
            'business_name' => 'Evil',
            'logo_path' => 'business-logos/evil.html',
            'is_active' => true,
        ]);
        $this->actingAs($this->user)->get(route('business-accounts.logo', $html))->assertNotFound();
    }
}
