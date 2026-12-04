<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Enums\MembershipStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
        $this->seed(SubscriptionFeatureSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: User}
     */
    private function workspaceWithPlan(string $planCode, string $roleSlug = 'owner'): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        Restaurant::factory()->create(['tenant_id' => $tenant->id]);

        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(Role::where('slug', $roleSlug)->first(), ['tenant_id' => $tenant->id]);

        $plan = SubscriptionPlan::where('code', $planCode)->firstOrFail();
        app(SubscriptionService::class)->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
        ], $user);

        return [$tenant, $user];
    }

    public function test_branch_creation_is_blocked_when_plan_limit_reached(): void
    {
        [$tenant, $user] = $this->workspaceWithPlan('free'); // max_branches = 1
        $restaurantId = Restaurant::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->value('id');

        Branch::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurantId,
            'name' => 'Existing',
            'code' => 'EX1',
            'slug' => 'existing-'.$tenant->id,
            'timezone' => $tenant->timezone,
            'currency' => $tenant->default_currency,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from("/{$tenant->slug}/branches/create")
            ->post("/{$tenant->slug}/branches", [
                'name' => 'Second Branch',
                'code' => 'EX2',
                'city' => 'Dar es Salaam',
            ])
            ->assertRedirect("/{$tenant->slug}/branches/create")
            ->assertSessionHasErrors('subscription');

        $this->assertSame(1, Branch::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count());
    }

    public function test_staff_invite_is_blocked_when_plan_limit_reached(): void
    {
        [$tenant, $user] = $this->workspaceWithPlan('free'); // max_staff = 3

        // Fill remaining active membership slots.
        for ($i = 0; $i < 2; $i++) {
            TenantMembership::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'user_id' => User::factory()->create()->id,
                'status' => MembershipStatus::Active->value,
            ]);
        }

        $cashierRoleId = Role::where('slug', 'cashier')->value('id');

        $this->actingAs($user)
            ->from("/{$tenant->slug}/staff")
            ->post("/{$tenant->slug}/staff", [
                'name' => 'Extra Staff',
                'email' => 'extra-staff@example.test',
                'roles' => [$cashierRoleId],
            ])
            ->assertRedirect("/{$tenant->slug}/staff")
            ->assertSessionHasErrors('subscription');

        $this->assertDatabaseMissing('users', ['email' => 'extra-staff@example.test']);
    }

    public function test_menu_item_creation_is_blocked_when_plan_limit_reached(): void
    {
        [$tenant, $user] = $this->workspaceWithPlan('free'); // max_menu_items = 30
        $restaurantId = Restaurant::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->value('id');
        $category = MenuCategory::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurantId,
            'name' => 'Mains',
            'slug' => 'mains',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 30; $i++) {
            MenuItem::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'restaurant_id' => $restaurantId,
                'category_id' => $category->id,
                'name' => 'Item '.$i,
                'slug' => 'item-'.$i,
                'base_price' => '1000.00',
                'currency' => 'TZS',
                'is_available' => true,
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => $i,
            ]);
        }

        $this->actingAs($user)
            ->from("/{$tenant->slug}/menu/items/create")
            ->post("/{$tenant->slug}/menu/items", [
                'category_id' => $category->id,
                'name' => 'Overflow Item',
                'base_price' => '1200.00',
                'sort_order' => 99,
                'is_available' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect("/{$tenant->slug}/menu/items/create")
            ->assertSessionHasErrors('subscription');

        $this->assertSame(30, MenuItem::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count());
    }
}
