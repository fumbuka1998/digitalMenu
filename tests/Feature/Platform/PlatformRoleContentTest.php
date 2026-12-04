<?php

namespace Tests\Feature\Platform;

use App\Enums\TenantStatus;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformRoleContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    private function platformUser(string $roleSlug): User
    {
        $user = User::factory()->create();
        $user->platformRoles()->attach(Role::where('slug', $roleSlug)->firstOrFail());

        return $user;
    }

    public function test_platform_support_dashboard_omits_tenant_management_actions(): void
    {
        $support = $this->platformUser('platform-support');
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);

        $this->actingAs($support)
            ->get('/platform')
            ->assertOk()
            ->assertSee($tenant->name)
            ->assertDontSee('New Tenant')
            ->assertDontSee(route('platform.tenants.edit', $tenant));
    }

    public function test_platform_super_admin_dashboard_shows_tenant_management_actions(): void
    {
        $admin = $this->platformUser('platform-super-admin');
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);

        $this->actingAs($admin)
            ->get('/platform')
            ->assertOk()
            ->assertSee('New Tenant')
            ->assertSee(route('platform.tenants.edit', $tenant));
    }
}
