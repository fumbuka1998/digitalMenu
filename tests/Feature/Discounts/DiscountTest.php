<?php

namespace Tests\Feature\Discounts;

use App\Enums\CouponType;
use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\Coupon;
use App\Models\MenuCategory;
use App\Models\MenuItem;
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
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: Restaurant, 2: User, 3: Branch, 4: TenantMembership}
     */
    private function workspace(string $roleSlug): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active, 'default_currency' => 'TZS']);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', $roleSlug)->firstOrFail(),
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

        $this->actingAs($user);

        return [$tenant, $restaurant, $user, $branch, $membership];
    }

    private function seedMenu(Tenant $tenant, Restaurant $restaurant): MenuItem
    {
        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);

        return MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Burger',
            'base_price' => 8000,
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    private function addToCart(Tenant $tenant, Branch $branch, MenuItem $item, int $quantity = 2, array $extra = []): void
    {
        $this->post("/{$tenant->slug}/pos/cart/add", array_merge([
            'branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => $quantity,
        ], $extra))->assertRedirect();
    }

    /**
     * @param  array<string,mixed>  $overrides
     */
    private function checkout(Tenant $tenant, Branch $branch, array $overrides = []): TestResponse
    {
        return $this->post("/{$tenant->slug}/pos/checkout", array_merge([
            'branch_id' => $branch->id,
            'order_type' => 'takeaway',
            'send_to_kitchen' => 0,
        ], $overrides));
    }

    private function latestOrder(Tenant $tenant): ?Order
    {
        return Order::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->first();
    }

    private function createCoupon(Tenant $tenant, array $attributes = []): Coupon
    {
        return Coupon::create(array_merge([
            'tenant_id' => $tenant->id,
            'code' => 'SAVE2000',
            'type' => CouponType::Fixed,
            'value' => 2000,
            'min_order_value' => 10000,
            'usage_limit' => 1,
            'usage_count' => 0,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'is_active' => true,
        ], $attributes));
    }

    public function test_waiter_cannot_apply_discount_without_permission(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('waiter');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'discount_type' => 'fixed',
            'discount_value' => 1000,
            'discount_reason' => 'Good customer',
        ])->assertSessionHasErrors(['discount_value']);

        $this->assertNull($this->latestOrder($tenant));
    }

    public function test_cashier_cannot_apply_discount_without_reason(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'discount_type' => 'fixed',
            'discount_value' => 1000,
        ])->assertSessionHasErrors(['discount_reason']);

        $this->assertNull($this->latestOrder($tenant));
    }

    public function test_cashier_cannot_apply_discount_above_approval_threshold(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'discount_type' => 'fixed',
            'discount_value' => 15000,
            'discount_reason' => 'Manager request',
        ])->assertSessionHasErrors(['discount_approved_by_user_id']);

        $this->assertNull($this->latestOrder($tenant));
    }

    public function test_owner_can_apply_approved_discount_above_threshold(): void
    {
        [$tenant, $restaurant, $user, $branch, $membership] = $this->workspace('owner');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'discount_type' => 'fixed',
            'discount_value' => 15000,
            'discount_reason' => 'Manager request',
            'discount_approved_by_user_id' => $user->id,
        ])->assertRedirect();

        $order = $this->latestOrder($tenant);
        $this->assertNotNull($order);
        $this->assertSame('15000.00', (string) $order->discount_total);
        $this->assertSame('1000.00', (string) $order->grand_total);
        $this->assertSame($user->id, $order->discount_approved_by_user_id);
        $this->assertNotNull($order->discount_approved_at);
        $this->assertSame($membership->tenant_id, $order->tenant_id);
    }

    public function test_percent_discount_uses_configured_threshold_and_calculation(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'discount_type' => 'percent',
            'discount_value' => 10,
            'discount_reason' => 'Promotion',
        ])->assertRedirect();

        $order = $this->latestOrder($tenant);
        $this->assertNotNull($order);
        $this->assertSame('1600.00', (string) $order->discount_total);
        $this->assertSame('14400.00', (string) $order->grand_total);
    }

    public function test_percent_discount_above_threshold_requires_approval(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'discount_type' => 'percent',
            'discount_value' => 15,
            'discount_reason' => 'Promotion',
        ])->assertSessionHasErrors(['discount_approved_by_user_id']);

        $this->assertNull($this->latestOrder($tenant));
    }

    public function test_valid_coupon_applies_and_respects_usage_limit(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $coupon = $this->createCoupon($tenant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'coupon_code' => 'save2000',
            'discount_reason' => 'Coupon promotion',
        ])->assertRedirect();

        $order = $this->latestOrder($tenant);
        $this->assertNotNull($order);
        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertSame('SAVE2000', $order->coupon_code);
        $this->assertSame('2000.00', (string) $order->discount_total);
        $this->assertSame('14000.00', (string) $order->grand_total);
        $this->assertSame(1, $coupon->fresh()->usage_count);

        $this->addToCart($tenant, $branch, $item, 1);
        $this->checkout($tenant, $branch, [
            'coupon_code' => 'SAVE2000',
            'discount_reason' => 'Coupon promotion',
        ])->assertSessionHasErrors(['coupon_code']);

        $this->assertSame(1, Coupon::withoutGlobalScope(TenantScope::class)->findOrFail($coupon->id)->usage_count);
    }

    public function test_coupon_from_other_tenant_is_rejected(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $otherTenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $this->createCoupon($otherTenant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'coupon_code' => 'SAVE2000',
            'discount_reason' => 'Coupon promotion',
        ])->assertSessionHasErrors(['coupon_code']);

        $this->assertNull($this->latestOrder($tenant));
    }

    public function test_coupon_branch_window_and_minimum_are_enforced(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $otherBranch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $this->createCoupon($tenant, [
            'code' => 'WRONGBRANCH',
            'branch_id' => $otherBranch->id,
        ]);
        $this->createCoupon($tenant, [
            'code' => 'EXPIRED',
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->subDay(),
        ]);
        $this->createCoupon($tenant, [
            'code' => 'MINSPEND',
            'min_order_value' => 50000,
        ]);
        $this->actingAs($user);

        foreach (['WRONGBRANCH', 'EXPIRED', 'MINSPEND'] as $code) {
            $this->addToCart($tenant, $branch, $item, 1);
            $this->checkout($tenant, $branch, [
                'coupon_code' => $code,
                'discount_reason' => 'Coupon promotion',
            ])->assertSessionHasErrors(['coupon_code']);

            $this->post("/{$tenant->slug}/pos/cart/clear", ['branch_id' => $branch->id])->assertRedirect();
        }

        $this->assertNull($this->latestOrder($tenant));
    }

    public function test_coupon_cannot_be_combined_with_manual_discount(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->createCoupon($tenant);
        $this->addToCart($tenant, $branch, $item);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'coupon_code' => 'SAVE2000',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
            'discount_reason' => 'Stacked discount',
        ])->assertSessionHasErrors(['coupon_code']);

        $this->assertNull($this->latestOrder($tenant));
    }

    public function test_line_discount_is_capped_at_line_total_and_persisted(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->addToCart($tenant, $branch, $item, 1, ['discount_total' => 99999]);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, ['discount_reason' => 'Damaged item'])->assertRedirect();

        $order = $this->latestOrder($tenant);
        $this->assertNotNull($order);
        $this->assertSame('8000.00', (string) $order->subtotal);
        $this->assertSame('8000.00', (string) $order->discount_total);
        $this->assertSame('0.00', (string) $order->grand_total);
        $this->assertSame('8000.00', (string) $order->items()->first()->discount_total);
        $this->assertSame('0.00', (string) $order->items()->first()->line_total);
    }

    public function test_negative_line_discount_is_rejected(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);

        $this->post("/{$tenant->slug}/pos/cart/add", [
            'branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
            'discount_total' => -100,
        ])->assertSessionHasErrors(['discount_total']);

        $this->assertNull($this->latestOrder($tenant));
    }

    public function test_order_discount_is_distributed_after_line_discounts(): void
    {
        [$tenant, $restaurant, $user, $branch] = $this->workspace('cashier');
        $item = $this->seedMenu($tenant, $restaurant);
        $this->addToCart($tenant, $branch, $item, 1, ['discount_total' => 1000]);
        $this->addToCart($tenant, $branch, $item, 1);
        $this->actingAs($user);

        $this->checkout($tenant, $branch, [
            'discount_type' => 'fixed',
            'discount_value' => 5000,
            'discount_reason' => 'Combined adjustment',
        ])->assertRedirect();

        $order = $this->latestOrder($tenant);
        $this->assertNotNull($order);
        $this->assertSame('16000.00', (string) $order->subtotal);
        $this->assertSame('6000.00', (string) $order->discount_total);
        $this->assertSame('10000.00', (string) $order->grand_total);

        $items = $order->items()->orderBy('sort_order')->get();
        $this->assertCount(2, $items);
        $this->assertSame(10000, (int) round((float) $items->sum(fn ($line) => (float) $line->line_total)));
        foreach ($items as $line) {
            $this->assertGreaterThan(0, (float) $line->discount_total);
            $this->assertGreaterThanOrEqual(0, (float) $line->line_total);
        }
    }
}
