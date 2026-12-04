<?php

namespace Tests\Feature\Tenancy;

use App\Enums\TenantStatus;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceRoleContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: User}
     */
    private function workspace(string $roleSlug): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', $roleSlug)->firstOrFail(),
            ['tenant_id' => $tenant->id],
        );

        return [$tenant, $user];
    }

    public function test_owner_dashboard_shows_full_management_and_operation_links(): void
    {
        [$tenant, $user] = $this->workspace('owner');

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertOk()
            ->assertSee('Quick actions')
            ->assertSee('Manage branches')
            ->assertSee('Manage staff')
            ->assertSee('Restaurant Profile')
            ->assertSee('Kitchen Display')
            ->assertSee('Reports')
            ->assertSee('Subscription')
            ->assertSee('Settings');
    }

    public function test_cashier_dashboard_only_shows_permitted_work_links(): void
    {
        [$tenant, $user] = $this->workspace('cashier');

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertOk()
            ->assertSee('Quick actions')
            ->assertSee('New order')
            ->assertSee('Tables')
            ->assertSee('Kitchen board')
            ->assertSee('Cashier shifts')
            ->assertSee('Categories')
            ->assertDontSee('Manage branches')
            ->assertDontSee('Manage staff')
            ->assertDontSee('Restaurant Profile')
            ->assertDontSee('Reports')
            ->assertDontSee('Subscription')
            ->assertDontSee('Settings');
    }

    public function test_kitchen_staff_dashboard_omits_pos_and_admin_links(): void
    {
        [$tenant, $user] = $this->workspace('kitchen-staff');

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertOk()
            ->assertSee('Orders')
            ->assertSee('Kitchen board')
            ->assertSee('Kitchen Display')
            ->assertSee('Categories')
            ->assertDontSee('New order')
            ->assertDontSee('Tables')
            ->assertDontSee('Cashier shifts')
            ->assertDontSee('Manage branches')
            ->assertDontSee('Manage staff')
            ->assertDontSee('Reports')
            ->assertDontSee('Subscription')
            ->assertDontSee('Settings');
    }

    public function test_accountant_dashboard_shows_reporting_without_operational_links(): void
    {
        [$tenant, $user] = $this->workspace('accountant');

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee('View staff')
            ->assertSee('Categories')
            ->assertDontSee('New order')
            ->assertDontSee('Orders')
            ->assertDontSee('Kitchen Display')
            ->assertDontSee('Cashier shifts')
            ->assertDontSee('Tables')
            ->assertDontSee('Branches')
            ->assertDontSee('Settings')
            ->assertDontSee('Subscription');
    }

    public function test_read_only_auditor_sees_view_labels_instead_of_management_labels(): void
    {
        [$tenant, $user] = $this->workspace('auditor');

        $this->actingAs($user)
            ->get("/{$tenant->slug}")
            ->assertOk()
            ->assertSee('View branches')
            ->assertSee('View staff')
            ->assertDontSee('Manage branches')
            ->assertDontSee('Manage staff')
            ->assertDontSee('New order')
            ->assertDontSee('Subscription');
    }
}
