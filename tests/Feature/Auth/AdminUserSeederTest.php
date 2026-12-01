<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_stops_when_password_is_empty(): void
    {
        config(['seeding.admin_username' => 'admin', 'seeding.admin_password' => '']);

        try {
            $this->seed(AdminUserSeeder::class);
            $this->fail('The seeder did not stop.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('SEED_ADMIN_PASSWORD is empty', $e->getMessage());
        }

        $this->assertDatabaseMissing('users', ['username' => 'admin']);
    }

    public function test_seeder_creates_admin_that_must_change_password(): void
    {
        $password = 'Seed'.Str::random(12).'7';
        config(['seeding.admin_username' => 'admin', 'seeding.admin_password' => $password]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->assertNotSame($password, $admin->password);
    }

    public function test_seeder_does_not_change_an_existing_user_password(): void
    {
        $original = 'Orig'.Str::random(12).'3';
        $admin = User::factory()->create(['username' => 'admin', 'password' => $original]);
        $hashBefore = $admin->password;

        config(['seeding.admin_username' => 'admin', 'seeding.admin_password' => 'Other'.Str::random(12).'4']);

        $this->seed(AdminUserSeeder::class);

        $admin->refresh();
        $this->assertSame($hashBefore, $admin->password);
        $this->assertFalse($admin->must_change_password);
        $this->assertSame(1, User::where('username', 'admin')->count());
    }
}
