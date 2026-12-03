<?php

namespace Tests\Feature;

use App\Models\BusinessAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Logos are static files in public/images/logos (in git). logo_path keeps
 * only the file name.
 */
class BusinessAccountLogoTest extends TestCase
{
    use RefreshDatabase;

    private const DEMO_LOGOS = ['dunkin.png', 'jollibee.jpg', 'kfc.png', 'mcdonalds.png'];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['must_change_password' => false]);
    }

    private function account(?string $logo, string $name = 'Acme'): BusinessAccount
    {
        return BusinessAccount::create([
            'client_name' => $name.' Corp',
            'business_name' => $name,
            'logo_path' => $logo,
            'is_active' => true,
        ]);
    }

    public function test_home_opens_business_accounts(): void
    {
        $this->actingAs($this->user)->get(route('home'))->assertRedirect(route('business-accounts.index'));
    }

    public function test_demo_logo_files_are_in_the_public_folder(): void
    {
        foreach (self::DEMO_LOGOS as $file) {
            $path = public_path(BusinessAccount::LOGO_DIR.'/'.$file);

            $this->assertFileExists($path);
            $this->assertContains(mime_content_type($path), ['image/jpeg', 'image/png', 'image/webp'], $file);
        }
    }

    public function test_list_sends_the_logo_url_or_null(): void
    {
        $withLogo = $this->account('kfc.png', 'Acme');
        $this->account(null, 'Zed');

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

    public function test_logo_url_points_to_the_public_file_with_a_version(): void
    {
        $url = $this->account('kfc.png')->logoUrl();

        $this->assertMatchesRegularExpression('#/images/logos/kfc\.png\?v=[0-9a-f]{10}$#', (string) $url);
    }

    public function test_logo_url_is_null_when_the_file_is_missing(): void
    {
        $this->assertNull($this->account('no-such-logo.png')->logoUrl());
    }

    public function test_logo_url_never_leaves_the_logo_folder(): void
    {
        // Only the file name is used, so "../" cannot reach another folder.
        $this->assertNull($this->account('../../.env')->logoUrl());
        $this->assertNull($this->account('../index.php')->logoUrl());
    }

    public function test_migration_changes_old_private_paths_to_file_names(): void
    {
        $old = $this->account('business-logos/kfc.png', 'Old');
        $none = $this->account(null, 'None');

        $migration = require database_path('migrations/2026_12_05_000001_move_business_logos_to_public_folder.php');
        $migration->up();

        $this->assertSame('kfc.png', DB::table('business_accounts')->where('id', $old->id)->value('logo_path'));
        $this->assertNull(DB::table('business_accounts')->where('id', $none->id)->value('logo_path'));

        $migration->down();
        $this->assertSame('business-logos/kfc.png', DB::table('business_accounts')->where('id', $old->id)->value('logo_path'));
    }

    public function test_old_private_logo_route_is_removed(): void
    {
        $this->actingAs($this->user)->get('/business-accounts/1/logo')->assertNotFound();
    }
}
