<?php

namespace Tests\Feature\Pos;

use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\TableSession;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: Restaurant, 2: User, 3: Branch}
     */
    private function workspace(string $roleSlug = 'owner'): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active, 'default_currency' => 'TZS']);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', $roleSlug)->first(),
            ['tenant_id' => $tenant->id],
        );

        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'name' => 'Main Branch',
            'is_active' => true,
        ]);

        if (! $membership->hasAllBranchesScope()) {
            $membership->branches()->attach($branch->id, ['tenant_id' => $tenant->id]);
        }

        return [$tenant, $restaurant, $user, $branch];
    }

    /**
     * @return array{0: MenuItem, 1: ModifierGroup, 2: ModifierOption}
     */
    private function seedMenu(Tenant $tenant, Restaurant $restaurant): array
    {
        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Burger',
            'base_price' => 8000,
            'is_active' => true,
            'is_available' => true,
        ]);
        $group = ModifierGroup::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Extras',
            'selection_type' => 'multiple',
            'is_required' => false,
            'min_select' => 0,
            'max_select' => 3,
            'is_active' => true,
        ]);
        $option = ModifierOption::factory()->create([
            'tenant_id' => $tenant->id,
            'modifier_group_id' => $group->id,
            'name' => 'Cheese',
            'price_adjustment' => 1500,
            'is_available' => true,
        ]);
        $item->modifierGroups()->attach($group->id, ['tenant_id' => $tenant->id, 'sort_order' => 0]);

        return [$item, $group, $option];
    }

    public function test_owner_can_view_pos_page(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('owner');
        $this->seedMenu($tenant, $restaurant);
        $this->actingAs($user);

        $this->get("/{$tenant->slug}/pos?branch_id={$branch->id}")
            ->assertOk()
            ->assertSee('Point of Sale')
            ->assertSee('Burger');
    }

    public function test_waiter_can_create_pos_order_with_modifiers(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('waiter');
        [$item, $group, $option] = $this->seedMenu($tenant, $restaurant);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/pos/cart/add", [
            'branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
            'modifiers' => [
                $group->id => [
                    $option->id => ['group_id' => $group->id, 'option_id' => $option->id],
                ],
            ],
        ])->assertRedirect();

        $response = $this->post("/{$tenant->slug}/pos/checkout", [
            'branch_id' => $branch->id,
            'order_type' => 'takeaway',
            'customer_name' => 'POS Guest',
            'send_to_kitchen' => 0,
        ]);
        $response->assertRedirect();

        $order = Order::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('pos', $order->source);
        $this->assertSame('POS Guest', $order->customer_name);
        $this->assertSame('19000.00', (string) $order->grand_total);
        $line = $order->items()->withoutGlobalScope(TenantScope::class)->first();
        $this->assertSame('8000.00', (string) $line->unit_price);
        $this->assertSame('1500.00', (string) $line->modifier_total);
        $this->assertSame(1, $line->modifiers()->withoutGlobalScope(TenantScope::class)->count());
        $this->assertSame($user->id, $order->placed_by_user_id);
    }

    public function test_cashier_can_apply_fixed_discount_to_pos_order(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        [$item] = $this->seedMenu($tenant, $restaurant);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/pos/cart/add", [
            'branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post("/{$tenant->slug}/pos/checkout", [
            'branch_id' => $branch->id,
            'order_type' => 'takeaway',
            'discount_type' => 'fixed',
            'discount_value' => 3000,
            'discount_reason' => 'Loyalty adjustment',
            'send_to_kitchen' => 0,
        ])->assertRedirect();

        $order = Order::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('fixed', $order->discount_type);
        $this->assertSame('3000.00', (string) $order->discount_value);
        $this->assertSame('3000.00', (string) $order->discount_total);
        $this->assertSame('13000.00', (string) $order->grand_total);
        $this->assertSame('Loyalty adjustment', $order->discount_reason);
    }

    public function test_pos_checkout_links_open_table_session(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('owner');
        [$item] = $this->seedMenu($tenant, $restaurant);
        $table = DiningTable::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
        ]);
        $session = TableSession::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'dining_table_id' => $table->id,
            'session_number' => 'TS-POS-TEST',
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/pos/cart/add", [
            'branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->post("/{$tenant->slug}/pos/checkout", [
            'branch_id' => $branch->id,
            'order_type' => 'dine_in',
            'dining_table_id' => $table->id,
            'send_to_kitchen' => 0,
        ])->assertRedirect();

        $order = Order::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->latest('id')->first();
        $this->assertSame($session->id, $order->table_session_id);
    }

    public function test_pos_checkout_with_send_to_kitchen_moves_to_preparing(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('owner');
        [$item] = $this->seedMenu($tenant, $restaurant);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/pos/cart/add", [
            'branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->post("/{$tenant->slug}/pos/checkout", [
            'branch_id' => $branch->id,
            'order_type' => 'counter',
            'send_to_kitchen' => 1,
        ])->assertRedirect();

        $order = Order::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->latest('id')->first();
        $this->assertSame('preparing', $order->status->value);
        $this->assertSame('counter', $order->source);
    }

    public function test_kitchen_staff_cannot_access_pos(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('kitchen-staff');
        $this->actingAs($user);

        $this->get("/{$tenant->slug}/pos?branch_id={$branch->id}")->assertForbidden();
        $this->post("/{$tenant->slug}/pos/cart/add", [
            'branch_id' => $branch->id,
            'menu_item_id' => 1,
            'quantity' => 1,
        ])->assertForbidden();
    }
}
