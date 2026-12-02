<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private string $password;

    private string $newPassword;

    protected function setUp(): void
    {
        parent::setUp();

        // Test values made in the test code. Not real passwords.
        $this->password = 'Old'.Str::random(10).'1';
        $this->newPassword = 'New'.Str::random(10).'2';
    }

    private function forcedUser(): User
    {
        return User::factory()->mustChangePassword()->create(['password' => $this->password]);
    }

    public function test_user_who_must_change_password_is_sent_to_change_password_page(): void
    {
        $user = $this->forcedUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('password.change'));

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('password.change'));
    }

    public function test_after_login_a_forced_user_ends_on_the_change_password_page(): void
    {
        $user = $this->forcedUser();

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => $this->password,
        ])->assertRedirect(route('business-accounts.index', absolute: false));

        $this->get(route('dashboard'))->assertRedirect(route('password.change'));
    }

    public function test_forced_user_can_open_the_change_password_page_and_log_out(): void
    {
        $user = $this->forcedUser();

        $this->actingAs($user)
            ->get(route('password.change'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ChangePassword')
                ->where('forced', true));

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->forcedUser();

        $this->actingAs($user)
            ->from(route('password.change'))
            ->put(route('password.update'), [
                'current_password' => 'wrong-'.$this->password,
                'password' => $this->newPassword,
                'password_confirmation' => $this->newPassword,
            ])
            ->assertSessionHasErrors(['current_password' => 'The current password is not correct.']);

        $this->assertTrue(Hash::check($this->password, $user->fresh()->password));
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_weak_password_is_rejected(): void
    {
        $user = $this->forcedUser();

        foreach (['short1', 'onlyletterslong', '1234567890'] as $weak) {
            $this->actingAs($user)
                ->from(route('password.change'))
                ->put(route('password.update'), [
                    'current_password' => $this->password,
                    'password' => $weak,
                    'password_confirmation' => $weak,
                ])
                ->assertSessionHasErrors('password');
        }

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_confirmation_must_match(): void
    {
        $user = $this->forcedUser();

        $this->actingAs($user)
            ->from(route('password.change'))
            ->put(route('password.update'), [
                'current_password' => $this->password,
                'password' => $this->newPassword,
                'password_confirmation' => $this->newPassword.'x',
            ])
            ->assertSessionHasErrors(['password' => 'The new passwords do not match.']);
    }

    public function test_same_password_is_rejected(): void
    {
        $user = $this->forcedUser();

        $this->actingAs($user)
            ->from(route('password.change'))
            ->put(route('password.update'), [
                'current_password' => $this->password,
                'password' => $this->password,
                'password_confirmation' => $this->password,
            ])
            ->assertSessionHasErrors(['password' => 'The new password must be different from the current password.']);

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_password_change_succeeds_and_user_can_open_the_dashboard(): void
    {
        $user = $this->forcedUser();

        $response = $this->actingAs($user)
            ->from(route('password.change'))
            ->put(route('password.update'), [
                'current_password' => $this->password,
                'password' => $this->newPassword,
                'password_confirmation' => $this->newPassword,
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('business-accounts.index'));
        $response->assertSessionHas('success', 'Your password was changed.');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check($this->newPassword, $user->password));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.username', $user->username)
                ->missing('auth.user.password'));
    }

    public function test_change_password_page_also_works_for_normal_users(): void
    {
        $user = User::factory()->create(['password' => $this->password]);

        $this->actingAs($user)
            ->get(route('password.change'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ChangePassword')
                ->where('forced', false));
    }
}
