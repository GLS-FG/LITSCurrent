<?php

namespace Tests\Feature;

use App\Enums\RolesEnum;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(RolesEnum $role): User
    {
        Role::findOrCreate($role->value, 'web');

        $user = User::factory()->create();
        Client::factory()->for($user)->create();
        $user->assignRole($role->value);

        return $user;
    }

    public function test_guests_are_redirected_from_staff_pages(): void
    {
        foreach (['/users', '/clients', '/reports', '/orders'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_client_role_cannot_open_staff_pages(): void
    {
        $client = $this->userWithRole(RolesEnum::CLIENT);

        foreach (['/users', '/clients', '/reports'] as $url) {
            $this->actingAs($client)->get($url)->assertForbidden();
        }
    }

    public function test_only_super_admin_can_open_reports(): void
    {
        $operator = $this->userWithRole(RolesEnum::OPERATOR);

        $this->actingAs($operator)->get('/reports')->assertForbidden();
    }

    public function test_user_without_any_role_cannot_open_staff_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/users')->assertForbidden();
    }

    public function test_super_admin_can_open_users_list(): void
    {
        $admin = $this->userWithRole(RolesEnum::SUPERADMIN);

        $this->actingAs($admin)->get('/users')->assertOk();
    }
}
