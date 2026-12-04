<?php

namespace Tests\Feature\Kitchen;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TenantStatus;
use App\Events\KitchenItemStatusChanged;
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
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KitchenRealtimeTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function itemTransitions(): array
    {
        return [
            'start new item' => ['new', 'preparing'],
            'mark preparing item ready' => ['preparing', 'ready'],
            'serve ready item' => ['ready', 'served'],
            'cancel new item' => ['new', 'cancelled'],
            'cancel preparing item' => ['preparing', 'cancelled'],
        ];
    }

    #[DataProvider('itemTransitions')]
    public function test_kds_item_update_dispatches_canonical_status_changed_event(string $fromStatus, string $toStatus): void
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(Role::where('slug', 'kitchen-staff')->firstOrFail(), ['tenant_id' => $tenant->id]);
        $membership->branches()->attach($branch->id, ['tenant_id' => $tenant->id]);

        $order = Order::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'KDS-'.uniqid(),
            'order_type' => 'dine_in',
            'source' => 'pos',
            'status' => OrderStatus::Confirmed->value,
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
            'kitchen_status' => KitchenStatus::from($fromStatus),
            'sort_order' => 0,
        ]);

        Event::fake([KitchenItemStatusChanged::class]);
        $this->actingAs($user);

        $this->postJson("/{$tenant->slug}/kitchen/items/{$item->public_id}/status", [
            'kitchen_status' => $toStatus,
        ])->assertOk();

        $this->assertSame($toStatus, $item->fresh()->kitchen_status->value);
        Event::assertDispatched(KitchenItemStatusChanged::class, function (KitchenItemStatusChanged $event) use ($item, $fromStatus, $toStatus): bool {
            return $event->item->public_id === $item->public_id
                && $event->fromStatus === $fromStatus
                && $event->toStatus === $toStatus;
        });
    }
}
