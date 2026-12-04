<?php

namespace Tests\Feature\Auth;

use App\Enums\TenantStatus;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_workspace(): void
    {
        $tenant = Tenant::factory()->create();

        $this->get("/{$tenant->slug}")->assertRedirect(route('login'));
    }

    public function test_owner_login_redirects_to_workspace_slug(): void
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $user = User::factory()->create();
        TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect("/{$tenant->slug}");
    }

    public function test_platform_admin_login_redirects_to_platform(): void
    {
        $user = User::factory()->create();
        $user->platformRoles()->attach(Role::where('slug', 'platform-super-admin')->first());

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/platform');
    }

    public function test_invalid_credentials_return_to_login_with_errors(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
