<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SessionExpiredTest extends TestCase
{
    public function test_inertia_request_with_expired_session_goes_to_login_with_message(): void
    {
        Route::middleware('web')->post('/_test/expired', fn () => abort(419));

        $this->post('/_test/expired', [], ['X-Inertia' => 'true'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('session_expired', true);
    }

    public function test_inertia_visit_after_session_ended_shows_message(): void
    {
        $this->get(route('dashboard'), ['X-Inertia' => 'true'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('session_expired', true);
    }

    public function test_normal_guest_visit_has_no_session_expired_message(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('session_expired');
    }
}
