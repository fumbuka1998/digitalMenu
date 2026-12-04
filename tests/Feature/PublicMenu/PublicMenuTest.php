<?php

namespace Tests\Feature\PublicMenu;

use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\QrToken;
use App\Models\Restaurant;
use App\Models\Tenant;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: Restaurant, 2: Branch, 3: DiningTable, 4: string}
     */
    private function menuContext(): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active, 'default_currency' => 'TZS']);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $table = DiningTable::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'table_number' => 'T1',
            'is_active' => true,
        ]);

        [$qrToken, $raw] = QrToken::issue([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'dining_table_id' => $table->id,
            'token_type' => 'table',
        ]);

        return [$tenant, $restaurant, $branch, $table, $raw];
    }

    public function test_public_menu_is_accessible_with_valid_token(): void
    {
        [$tenant, $restaurant, , , $raw] = $this->menuContext();

        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'name' => 'Starters',
            'is_active' => true,
        ]);
        MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Spring Rolls',
            'base_price' => 5000,
            'is_active' => true,
            'is_available' => true,
        ]);

        $this->get("/menu/{$raw}")
            ->assertOk()
            ->assertSee($tenant->name)
            ->assertSee('Starters')
            ->assertSee('Spring Rolls');
    }

    public function test_revoked_or_invalid_token_is_rejected(): void
    {
        [, , , , $raw] = $this->menuContext();

        $qr = QrToken::withoutGlobalScope(TenantScope::class)
            ->where('token_hash', QrToken::hashToken($raw))
            ->firstOrFail();
        $qr->revoke();

        $this->get("/menu/{$raw}")->assertNotFound();
        $this->get('/menu/invalid-token-value')->assertNotFound();
    }

    public function test_customer_can_add_to_cart_and_submit_order(): void
    {
        [$tenant, $restaurant, , , $raw] = $this->menuContext();

        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'name' => 'Mains',
            'is_active' => true,
        ]);
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Chicken',
            'base_price' => 10000,
            'is_active' => true,
            'is_available' => true,
        ]);
        $group = ModifierGroup::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Size',
            'selection_type' => 'single',
            'min_select' => 1,
            'max_select' => 1,
            'is_required' => true,
            'is_active' => true,
        ]);
        $option = ModifierOption::factory()->create([
            'tenant_id' => $tenant->id,
            'modifier_group_id' => $group->id,
            'name' => 'Large',
            'price_adjustment' => 2000,
            'is_available' => true,
        ]);
        $item->modifierGroups()->attach($group->id, ['tenant_id' => $tenant->id, 'sort_order' => 0]);

        $this->post("/menu/{$raw}/cart/add", [
            'menu_item_id' => $item->id,
            'quantity' => 2,
            'modifiers' => [
                'k' => ['group_id' => $group->id, 'option_id' => $option->id],
            ],
        ])->assertRedirect(route('public.menu.cart', ['token' => $raw]));

        $this->get("/menu/{$raw}/cart")
            ->assertOk()
            ->assertSee('Chicken');

        $idempotency = 'idem-test-key-1';
        $response = $this->post("/menu/{$raw}/checkout", [
            'customer_name' => 'Asha',
            'order_type' => 'dine_in',
            'idempotency_key' => $idempotency,
        ]);

        $response->assertRedirect();
        $order = Order::withoutGlobalScope(TenantScope::class)->first();
        $this->assertNotNull($order);
        $orderItem = $order->items()->withoutGlobalScope(TenantScope::class)->first();
        $this->assertSame('10000.00', (string) $orderItem->unit_price);
        $this->assertSame('2000.00', (string) $orderItem->modifier_total);
        $this->assertSame('24000.00', (string) $order->grand_total); // (10000+2000)*2
        $this->assertCount(1, $orderItem->modifiers()->withoutGlobalScope(TenantScope::class)->get());
        $this->assertSame('Asha', $order->customer_name);

        // Duplicate submission with same idempotency key should not create another order
        $this->post("/menu/{$raw}/checkout", [
            'customer_name' => 'Asha',
            'order_type' => 'dine_in',
            'idempotency_key' => $idempotency,
        ]);
        $this->assertSame(1, Order::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_server_recalculates_prices_and_rejects_unavailable_items(): void
    {
        [$tenant, $restaurant, , , $raw] = $this->menuContext();

        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Fish',
            'base_price' => 8000,
            'is_active' => true,
            'is_available' => false,
        ]);

        $this->post("/menu/{$raw}/cart/add", [
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ])->assertSessionHas('error');

        $this->post("/menu/{$raw}/checkout", [
            'customer_name' => 'Test',
        ])->assertRedirect(route('public.menu.cart', ['token' => $raw]));
        $this->assertSame(0, Order::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_tracking_endpoint_shows_order_without_sensitive_staff_details(): void
    {
        [$tenant, $restaurant, , , $raw] = $this->menuContext();

        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Juice',
            'base_price' => 3000,
            'is_active' => true,
            'is_available' => true,
        ]);

        $this->post("/menu/{$raw}/cart/add", ['menu_item_id' => $item->id, 'quantity' => 1]);
        $this->post("/menu/{$raw}/checkout", ['customer_name' => 'Guest', 'idempotency_key' => 'track-1']);

        $order = Order::withoutGlobalScope(TenantScope::class)->firstOrFail();
        // issue a fresh tracking token to test /track
        $tracking = Str::random(40);
        $order->forceFill(['customer_tracking_hash' => hash('sha256', $tracking)])->save();

        $this->get("/track/{$tracking}")
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Juice')
            ->assertDontSee('placed_by_user_id');
    }
}
