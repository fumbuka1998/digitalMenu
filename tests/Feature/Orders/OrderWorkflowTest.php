<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TenantStatus;
use App\Models\Order;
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

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: Restaurant, 2: User, 3: TenantMembership}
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

        return [$tenant, $restaurant, $user, $membership];
    }

    private function createOrder(Tenant $tenant, Restaurant $restaurant, OrderStatus $status = OrderStatus::Pending): Order
    {
        $branch = $restaurant->branches()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'name' => 'Main',
            'code' => 'M'.$tenant->id,
            'slug' => 'main-'.$tenant->id,
            'is_active' => true,
        ]);

        return Order::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'ORD-TEST-'.uniqid(),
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
    }

    public function test_owner_can_view_orders_index_and_show(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace('owner');
        $order = $this->createOrder($tenant, $restaurant, OrderStatus::Pending);
        $this->actingAs($user);

        $this->get("/{$tenant->slug}/orders")->assertOk()->assertSee($order->order_number);
        $this->get("/{$tenant->slug}/orders/{$order->public_id}")->assertOk()->assertSee($order->order_number);
    }

    public function test_owner_can_transition_order_through_lifecycle(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace('owner');
        $order = $this->createOrder($tenant, $restaurant, OrderStatus::Pending);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'confirmed'])
            ->assertRedirect();
        $this->assertSame(OrderStatus::Confirmed->value, $order->fresh()->status->value);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'preparing'])
            ->assertRedirect();
        $this->assertSame(OrderStatus::Preparing->value, $order->fresh()->status->value);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'ready'])
            ->assertRedirect();
        $this->assertSame(OrderStatus::Ready->value, $order->fresh()->status->value);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'served'])
            ->assertRedirect();
        $this->assertSame(OrderStatus::Served->value, $order->fresh()->status->value);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'completed'])
            ->assertRedirect();
        $this->assertSame(OrderStatus::Completed->value, $order->fresh()->status->value);

        $histories = $order->statusHistories()->withoutGlobalScope(TenantScope::class)->get();
        $this->assertGreaterThanOrEqual(5, $histories->count());
    }

    public function test_invalid_transition_is_rejected(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace('owner');
        $order = $this->createOrder($tenant, $restaurant, OrderStatus::Pending);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'completed'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Pending->value, $order->fresh()->status->value);
    }

    public function test_waiter_cannot_complete_order_but_can_progress_to_served(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace('waiter');
        $order = $this->createOrder($tenant, $restaurant, OrderStatus::Pending);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'confirmed'])
            ->assertRedirect();
        $this->assertSame(OrderStatus::Confirmed->value, $order->fresh()->status->value);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'preparing'])
            ->assertRedirect();
        $this->assertSame(OrderStatus::Preparing->value, $order->fresh()->status->value);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'ready'])->assertRedirect();
        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'served'])->assertRedirect();

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/transition", ['to_status' => 'completed'])
            ->assertForbidden();
        $this->assertSame(OrderStatus::Served->value, $order->fresh()->status->value);
    }

    public function test_cross_tenant_order_is_not_accessible(): void
    {
        [$tenantA, $restaurantA, $userA] = $this->workspace('owner');
        [$tenantB, $restaurantB] = $this->workspace('owner');
        $orderB = $this->createOrder($tenantB, $restaurantB, OrderStatus::Pending);

        $this->actingAs($userA);
        $this->get("/{$tenantA->slug}/orders/{$orderB->public_id}")->assertNotFound();
    }
}
