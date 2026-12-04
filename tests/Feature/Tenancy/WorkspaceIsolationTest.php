<?php

namespace Tests\Feature\Tenancy;

use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: User, 2: TenantMembership, 3: Branch}
     */
    private function createWorkspace(string $roleSlug = 'owner'): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
        ]);

        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', $roleSlug)->first(),
            ['tenant_id' => $tenant->id],
        );

        return [$tenant, $user, $membership, $branch];
    }

    public function test_owner_can_view_workspace_pages(): void
    {
        [$tenant, $user] = $this->createWorkspace();

        $this->actingAs($user);

        $this->get("/{$tenant->slug}")->assertOk();
        $this->get("/{$tenant->slug}/branches")->assertOk();
        $this->get("/{$tenant->slug}/staff")->assertOk();
        $this->get("/{$tenant->slug}/profile")->assertOk();
    }

    public function test_unknown_tenant_slug_returns_404(): void
    {
        [, $user] = $this->createWorkspace();

        $this->actingAs($user)
            ->get('/no-such-tenant')
            ->assertNotFound();
    }

    public function test_member_without_membership_gets_403(): void
    {
        [$tenant] = $this->createWorkspace();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get("/{$tenant->slug}")
            ->assertForbidden();
    }

    public function test_cross_tenant_branch_is_not_reachable(): void
    {
        [$tenantA, $userA] = $this->createWorkspace();
        [$tenantB] = $this->createWorkspace();

        $victim = Branch::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantB->id)
            ->first();

        $this->actingAs($userA)
            ->get("/{$tenantA->slug}/branches/{$victim->public_id}/edit")
            ->assertNotFound();
    }

    public function test_branch_from_other_tenant_cannot_be_deleted(): void
    {
        [$tenantA, $userA] = $this->createWorkspace();
        [$tenantB] = $this->createWorkspace();
        $victim = Branch::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantB->id)
            ->first();

        $this->actingAs($userA)
            ->delete("/{$tenantA->slug}/branches/{$victim->public_id}")
            ->assertNotFound();

        $this->assertNull(
            Branch::withoutGlobalScope(TenantScope::class)
                ->whereKey($victim->id)
                ->value('deleted_at'),
        );
    }

    public function test_cashier_cannot_view_staff_or_settings(): void
    {
        [$tenant] = $this->createWorkspace('cashier');

        $cashier = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $cashier->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', 'cashier')->first(),
            ['tenant_id' => $tenant->id],
        );

        $this->actingAs($cashier);

        $this->get("/{$tenant->slug}")->assertOk();
        $this->get("/{$tenant->slug}/staff")->assertForbidden();
        $this->get("/{$tenant->slug}/profile")->assertForbidden();
    }

    public function test_tenant_member_cannot_access_platform_area(): void
    {
        [, $user] = $this->createWorkspace();

        $this->actingAs($user)
            ->get('/platform')
            ->assertForbidden();
    }

    public function test_platform_admin_can_access_platform_area(): void
    {
        $admin = User::factory()->create();
        $admin->platformRoles()->attach(Role::where('slug', 'platform-super-admin')->first());

        $this->actingAs($admin)
            ->get('/platform')
            ->assertOk();
    }

    public function test_suspended_tenant_member_sees_suspended_page(): void
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Suspended]);
        $user = User::factory()->create();
        TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertForbidden()
            ->assertSee('suspend', false);
    }

    public function test_pending_tenant_member_sees_pending_page(): void
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Pending]);
        $user = User::factory()->create();
        TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertForbidden()
            ->assertSee('pend', false);
    }
}
