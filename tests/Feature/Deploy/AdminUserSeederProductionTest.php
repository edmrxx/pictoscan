<?php

namespace Tests\Feature\Deploy;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Production guard of AdminUserSeeder. The seeder is called directly,
 * because "db:seed" asks for a confirmation in production.
 */
class AdminUserSeederProductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app['env'] = 'production';
    }

    private function runSeeder(string $password): void
    {
        config(['seeding.admin_username' => 'admin', 'seeding.admin_password' => $password]);

        $this->app->make(AdminUserSeeder::class)->run();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function badPasswords(): array
    {
        return [
            'empty' => ['', 'is empty'],
            'short' => ['Ab1!xyz', 'too short'],
            'eleven characters' => ['Abcdefgh12!', 'too short'],
            'weak' => ['password1234', 'weak password'],
            'weak, other case' => ['Password1234', 'weak password'],
        ];
    }

    #[DataProvider('badPasswords')]
    public function test_seeder_stops_on_a_bad_password(string $password, string $message): void
    {
        try {
            $this->runSeeder($password);
            $this->fail('The seeder did not stop.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            // The message never shows the password.
            if ($password !== '') {
                $this->assertStringNotContainsString($password, $e->getMessage());
            }
        }

        $this->assertDatabaseMissing('users', ['username' => 'admin']);
    }

    public function test_seeder_creates_admin_with_a_strong_password(): void
    {
        $password = 'Prod'.Str::random(16).'9!';

        $this->runSeeder($password);

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check($password, $admin->password));
    }

    public function test_seeder_does_not_change_an_existing_admin(): void
    {
        $admin = User::factory()->create(['username' => 'admin', 'password' => 'Orig'.Str::random(16)]);
        $hashBefore = $admin->password;

        // Even a weak value does not matter: the existing user is kept as it is.
        $this->runSeeder('password1234');

        $this->assertSame($hashBefore, $admin->refresh()->password);
    }

    public function test_local_environment_keeps_the_old_rule(): void
    {
        $this->app['env'] = 'local';

        $this->runSeeder('short');

        $this->assertDatabaseHas('users', ['username' => 'admin']);
    }
}
