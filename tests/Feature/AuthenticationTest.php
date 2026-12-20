<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_sign_in(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('jobs.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_account_locks_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 15 minutes.']);

        $this->assertGuest();
    }

    public function test_new_user_must_accept_privacy_notice(): void
    {
        $user = User::factory()->create(['privacy_accepted_at' => null]);

        $this->actingAs($user)->get('/jobs')->assertRedirect(route('privacy.show'));
        $this->actingAs($user)->post('/privacy')->assertRedirect(route('jobs.index'));
        $this->actingAs($user)->get('/jobs')->assertOk();
    }

    public function test_deactivated_user_is_signed_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/jobs')->assertOk();

        $user->update(['is_active' => false]);

        $this->actingAs($user)->get('/jobs')->assertRedirect(route('login'));
    }
}
