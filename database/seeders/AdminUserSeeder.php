<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public const MIN_PRODUCTION_LENGTH = 12;

    /**
     * Well-known weak passwords (12 characters or more, because shorter
     * values are already refused). Compared without case.
     *
     * @var list<string>
     */
    private const WEAK_PASSWORDS = [
        '123456789012',
        '111111111111',
        '000000000000',
        '123123123123',
        'password1234',
        'password123!',
        'passwordpassword',
        'administrator',
        'admin1234567',
        'adminadmin123',
        'qwerty123456',
        'qwertyuiop123',
        '1q2w3e4r5t6y',
        'abc123456789',
        'changeme1234',
        'letmeinletmein',
        'welcome12345',
        'iloveyou1234',
    ];

    /**
     * Create the initial admin user.
     *
     * - Creates the user only if the username does not exist.
     * - Never changes the password of an existing user.
     * - Stops with an error if SEED_ADMIN_PASSWORD is empty.
     * - Production: also stops if the password is shorter than 12
     *   characters or is a well-known weak password.
     * - Never prints or logs the password.
     */
    public function run(): void
    {
        $username = trim((string) config('seeding.admin_username'));

        if ($username === '') {
            throw new RuntimeException('SEED_ADMIN_USERNAME is empty. Set it in .env, then run the seeder again.');
        }

        if (User::where('username', $username)->exists()) {
            $this->command?->info("Admin user [{$username}] already exists. No change was made.");

            return;
        }

        $password = (string) config('seeding.admin_password');

        if ($password === '') {
            throw new RuntimeException('SEED_ADMIN_PASSWORD is empty. Type a strong password in .env, then run the seeder again.');
        }

        if (app()->isProduction()) {
            $this->guardProductionPassword($password);
        }

        $user = new User([
            'name' => 'Administrator',
            'username' => $username,
            'password' => $password,
        ]);
        $user->is_active = true;
        $user->must_change_password = true;
        $user->save();

        $this->command?->info("Admin user [{$username}] created. The user must change the password on first sign in.");
    }

    /**
     * The error messages never contain the password.
     */
    private function guardProductionPassword(string $password): void
    {
        if (mb_strlen($password) < self::MIN_PRODUCTION_LENGTH) {
            throw new RuntimeException('SEED_ADMIN_PASSWORD is too short for production. Use at least '.self::MIN_PRODUCTION_LENGTH.' characters, then run the seeder again.');
        }

        if (in_array(mb_strtolower($password), self::WEAK_PASSWORDS, true)) {
            throw new RuntimeException('SEED_ADMIN_PASSWORD is a well-known weak password. Use a strong password, then run the seeder again.');
        }
    }
}
