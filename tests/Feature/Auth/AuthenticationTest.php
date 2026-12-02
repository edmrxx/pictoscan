<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private string $password;

    protected function setUp(): void
    {
        parent::setUp();

        // A test value made in the test code. Not a real password.
        $this->password = 'Test'.Str::random(12).'9';
    }

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(['password' => $this->password, ...$attributes]);
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('app.name', config('app.name')));
    }

    public function test_user_can_log_in_with_correct_username_and_password(): void
    {
        $user = $this->makeUser();

        $response = $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => $this->password,
        ]);

        $response->assertRedirect(route('business-accounts.index', absolute: false));
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $this->assertSame('127.0.0.1', $user->last_login_ip);
    }

    public function test_remember_me_sets_the_remember_cookie(): void
    {
        $user = $this->makeUser();

        $response = $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => $this->password,
            'remember' => true,
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
        $response->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_login_fails_with_wrong_password_and_shows_a_generic_message(): void
    {
        $user = $this->makeUser();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'wrong-'.$this->password,
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['username' => 'The username or password is not correct.']);
        $this->assertGuest();
    }

    public function test_login_fails_with_unknown_username_and_shows_the_same_message(): void
    {
        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => 'nobody-'.Str::random(6),
            'password' => $this->password,
        ]);

        $response->assertSessionHasErrors(['username' => 'The username or password is not correct.']);
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = $this->makeUser(['is_active' => false]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => $user->username,
            'password' => $this->password,
        ]);

        $response->assertSessionHasErrors(['username' => 'The username or password is not correct.']);
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_failed_attempts(): void
    {
        $user = $this->makeUser();
        $lockPattern = '/^Too many sign-in attempts\. Try again in \d+ seconds\.$/';

        for ($i = 0; $i < 4; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'username' => $user->username,
                'password' => 'wrong-'.$this->password,
            ])->assertSessionHasErrors(['username' => 'The username or password is not correct.']);
        }

        // The 5th failure shows the lock message.
        $this->from(route('login'))->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'wrong-'.$this->password,
        ])->assertSessionHasErrors('username');
        $this->assertMatchesRegularExpression($lockPattern, session('errors')->first('username'));

        // The next attempt is blocked, even with the correct password.
        $this->from(route('login'))->post(route('login.store'), [
            'username' => $user->username,
            'password' => $this->password,
        ])->assertSessionHasErrors('username');
        $this->assertMatchesRegularExpression($lockPattern, session('errors')->first('username'));
        $this->assertGuest();
    }

    public function test_lock_is_per_username(): void
    {
        $locked = $this->makeUser();
        $other = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['username' => $locked->username, 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['username' => $other->username, 'password' => $this->password]);

        $this->assertAuthenticatedAs($other);
    }

    public function test_successful_login_clears_failed_attempts(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.store'), ['username' => $user->username, 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['username' => $user->username, 'password' => $this->password]);

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, RateLimiter::attempts('login|'.Str::lower($user->username).'|127.0.0.1'));
    }

    public function test_authenticated_user_is_sent_away_from_the_login_page(): void
    {
        $this->actingAs($this->makeUser())
            ->get(route('login'))
            ->assertRedirect(route('business-accounts.index'));
    }

    public function test_user_can_log_out(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
        $this->assertGuest();
    }

    public function test_logout_needs_post(): void
    {
        $this->actingAs($this->makeUser())
            ->get('/logout')
            ->assertStatus(405);
    }
}
