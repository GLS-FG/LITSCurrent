<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_loads_for_guests(): void
    {
        $this->get(route('auth.create'))->assertOk();
    }

    public function test_guests_are_redirected_to_login_from_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_user_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->post(route('auth.store'), [
            'email' => $user->email,
            'password' => 'secret-pass-123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_log_in_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->from(route('auth.create'))
            ->post(route('auth.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('auth.create'))
            ->assertSessionHasErrors('error');

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post(route('auth.store'), [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('auth.destroy'))
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_logged_in_users_cannot_see_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('auth.create'))
            ->assertRedirect();
    }
}
