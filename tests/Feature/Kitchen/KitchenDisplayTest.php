<?php

namespace Tests\Feature\Kitchen;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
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

class KitchenDisplayTest extends TestCase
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
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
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
            'is_active' => true,
        ]);

        if (! $membership->hasAllBranchesScope()) {
            $membership->branches()->attach($branch->id, ['tenant_id' => $tenant->id]);
        }

        return [$tenant, $restaurant, $user, $branch];
    }

    private function createKitchenOrder(Tenant $tenant, Branch $branch, OrderStatus $status = OrderStatus::Confirmed): array
    {
        $order = Order::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'restaurant_id' => $branch->restaurant_id,
            'order_number' => 'KDS-'.uniqid(),
            'order_type' => 'dine_in',
            'source' => 'pos',
            'status' => $status->value,
            'payment_status' => PaymentStatus::Unpaid->value,
            'subtotal' => 10000,
            'discount_total' => 0,
            'tax_total' => 0,
            'service_charge_total' => 0,
            'delivery_fee' => 0,
            'grand_total' => 10000,
            'amount_paid' => 0,
            'amount_refunded' => 0,
            'balance_due' => 10000,
            'currency' => 'TZS',
        ]);

        $item = OrderItem::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'item_name' => 'Test Dish',
            'quantity' => 1,
            'unit_price' => 10000,
            'modifier_total' => 0,
            'discount_total' => 0,
            'tax_total' => 0,
            'line_total' => 10000,
            'currency' => 'TZS',
            'kitchen_status' => 'new',
            'sort_order' => 0,
        ]);

        return [$order, $item];
    }

    public function test_kitchen_staff_can_view_kitchen_board_and_data(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('kitchen-staff');
        [$order] = $this->createKitchenOrder($tenant, $branch, OrderStatus::Confirmed);
        $this->actingAs($user);

        $this->get("/{$tenant->slug}/kitchen?branch_id={$branch->id}")
            ->assertOk()
            ->assertSee('Kitchen Display');

        $this->getJson("/{$tenant->slug}/kitchen/data?branch_id={$branch->id}")
            ->assertOk()
            ->assertJsonFragment(['order_number' => $order->order_number]);
    }

    public function test_kitchen_item_progress_updates_item_and_auto_progresses_order(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('kitchen-staff');
        [$order, $item] = $this->createKitchenOrder($tenant, $branch, OrderStatus::Confirmed);
        $this->actingAs($user);

        $this->postJson("/{$tenant->slug}/kitchen/items/{$item->public_id}/status", ['kitchen_status' => 'preparing'])
            ->assertOk();

        $item = $item->fresh();
        $order = $order->fresh();
        $this->assertSame('preparing', $item->kitchen_status->value);
        $this->assertSame(OrderStatus::Preparing->value, $order->status->value);

        $this->postJson("/{$tenant->slug}/kitchen/items/{$item->public_id}/status", ['kitchen_status' => 'ready'])
            ->assertOk();

        $item = $item->fresh();
        $order = $order->fresh();
        $this->assertSame('ready', $item->kitchen_status->value);
        $this->assertSame(OrderStatus::Ready->value, $order->status->value);
    }

    public function test_invalid_kitchen_item_transition_is_rejected(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('kitchen-staff');
        [, $item] = $this->createKitchenOrder($tenant, $branch, OrderStatus::Confirmed);
        $this->actingAs($user);

        $this->postJson("/{$tenant->slug}/kitchen/items/{$item->public_id}/status", ['kitchen_status' => 'ready'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('kitchen_status');

        $this->assertSame('new', $item->fresh()->kitchen_status->value);
    }

    public function test_kitchen_page_exposes_realtime_channel_and_auth_endpoint(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('kitchen-staff');
        $this->actingAs($user);

        $this->get("/{$tenant->slug}/kitchen?branch_id={$branch->id}")
            ->assertOk()
            ->assertSee("tenant.{$tenant->id}.branch.{$branch->id}.kitchen")
            ->assertSee('name="broadcast-auth-endpoint"', false)
            ->assertSee(url('/broadcasting/auth'), false)
            ->assertSee('.kitchen.item.status.changed')
            ->assertSee('.order.created')
            ->assertSee('.order.status.changed');
    }
}
