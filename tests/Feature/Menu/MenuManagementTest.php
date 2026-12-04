<?php

namespace Tests\Feature\Menu;

use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\BranchMenuAvailability;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemImage;
use App\Models\ModifierGroup;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: Restaurant, 2: User}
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

        return [$tenant, $restaurant, $user];
    }

    public function test_owner_can_view_menu_and_settings_pages(): void
    {
        [$tenant, , $user] = $this->workspace();

        $this->actingAs($user);

        $this->get("/{$tenant->slug}/menu/categories")->assertOk();
        $this->get("/{$tenant->slug}/menu/items")->assertOk();
        $this->get("/{$tenant->slug}/menu/modifiers")->assertOk();
        $this->get("/{$tenant->slug}/settings")->assertOk();
    }

    public function test_owner_can_create_category_item_and_modifier_group(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/menu/categories", [
            'name' => 'Starters',
            'sort_order' => 1,
            'is_active' => 1,
        ])->assertRedirect(route('menu.categories.index', ['tenant' => $tenant->slug]));

        $category = MenuCategory::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('name', 'Starters')
            ->firstOrFail();

        $this->post("/{$tenant->slug}/menu/modifiers", [
            'name' => 'Size',
            'selection_type' => 'single',
            'min_select' => 1,
            'max_select' => 1,
            'is_required' => 1,
            'is_active' => 1,
            'options' => [
                ['name' => 'Small', 'price_adjustment' => 0, 'is_available' => 1, 'sort_order' => 0],
                ['name' => 'Large', 'price_adjustment' => 2000, 'is_available' => 1, 'sort_order' => 1],
            ],
        ])->assertRedirect(route('menu.modifiers.index', ['tenant' => $tenant->slug]));

        $group = ModifierGroup::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('name', 'Size')
            ->firstOrFail();

        $this->assertSame(2, $group->options()->withoutGlobalScope(TenantScope::class)->count());

        $this->post("/{$tenant->slug}/menu/items", [
            'name' => 'Chicken Wings',
            'category_id' => $category->id,
            'base_price' => 12000,
            'is_available' => 1,
            'is_active' => 1,
            'modifier_group_ids' => [$group->id],
        ])->assertRedirect(route('menu.items.index', ['tenant' => $tenant->slug]));

        $item = MenuItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('name', 'Chicken Wings')
            ->firstOrFail();

        $this->assertSame($restaurant->id, $item->restaurant_id);
        $this->assertSame(1, $item->modifierGroups()->withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_owner_can_configure_branch_availability_for_menu_item(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/menu/items", [
            'name' => 'Branch Special',
            'category_id' => $category->id,
            'base_price' => 12000,
            'is_available' => 1,
            'is_active' => 1,
            'branch_availability' => [
                0 => [
                    'branch_id' => $branch->id,
                    'override' => 1,
                    'is_available' => 0,
                    'price_override' => 15000,
                    'available_from' => '09:00',
                    'available_until' => '17:00',
                ],
            ],
        ])->assertRedirect(route('menu.items.index', ['tenant' => $tenant->slug]));

        $item = MenuItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('name', 'Branch Special')
            ->firstOrFail();
        $override = BranchMenuAvailability::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branch->id)
            ->where('menu_item_id', $item->id)
            ->firstOrFail();

        $this->assertFalse($override->is_available);
        $this->assertSame('15000.00', (string) $override->price_override);
        $this->assertSame('09:00', $override->available_from);
        $this->assertSame('17:00', $override->available_until);

        $this->put("/{$tenant->slug}/menu/items/{$item->public_id}", [
            'name' => 'Branch Special',
            'category_id' => $category->id,
            'base_price' => 12000,
            'is_available' => 1,
            'is_active' => 1,
            'branch_availability' => [],
        ])->assertRedirect(route('menu.items.index', ['tenant' => $tenant->slug]));

        $this->assertSame(0, BranchMenuAvailability::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('menu_item_id', $item->id)
            ->count());
    }

    public function test_branch_availability_validation_rejects_other_tenant_branch(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        [, $otherRestaurant] = $this->workspace();
        $otherBranch = Branch::factory()->create([
            'restaurant_id' => $otherRestaurant->id,
        ]);
        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $this->actingAs($user);

        $this->from("/{$tenant->slug}/menu/items/create")
            ->post("/{$tenant->slug}/menu/items", [
                'name' => 'Invalid Branch Item',
                'category_id' => $category->id,
                'base_price' => 1000,
                'branch_availability' => [
                    0 => [
                        'branch_id' => $otherBranch->id,
                        'override' => 1,
                        'is_available' => 1,
                    ],
                ],
            ])->assertRedirect("/{$tenant->slug}/menu/items/create")
            ->assertSessionHasErrors('branch_availability.0.branch_id');
    }

    public function test_owner_can_upload_and_remove_menu_item_gallery_images(): void
    {
        Storage::fake('public');
        [$tenant, $restaurant, $user] = $this->workspace();
        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/menu/items", [
            'name' => 'Gallery Item',
            'category_id' => $category->id,
            'base_price' => 9000,
            'is_available' => 1,
            'is_active' => 1,
            'images' => [
                UploadedFile::fake()->image('front.jpg'),
                UploadedFile::fake()->image('back.jpg'),
            ],
        ])->assertRedirect(route('menu.items.index', ['tenant' => $tenant->slug]));

        $item = MenuItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('name', 'Gallery Item')
            ->firstOrFail();
        $images = MenuItemImage::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('menu_item_id', $item->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(2, $images);
        $this->assertSame([1, 2], $images->pluck('sort_order')->all());
        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }

        $removedPath = $images->first()->path;
        $this->put("/{$tenant->slug}/menu/items/{$item->public_id}", [
            'name' => 'Gallery Item',
            'category_id' => $category->id,
            'base_price' => 9000,
            'is_available' => 1,
            'is_active' => 1,
            'removed_image_ids' => [$images->first()->public_id],
        ])->assertRedirect(route('menu.items.index', ['tenant' => $tenant->slug]));

        $this->assertSame(1, MenuItemImage::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('menu_item_id', $item->id)
            ->count());
        Storage::disk('public')->assertMissing($removedPath);
    }

    public function test_gallery_image_validation_rejects_other_tenant_image(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        [, $otherRestaurant] = $this->workspace();
        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
        ]);
        $otherItem = MenuItem::factory()->create([
            'restaurant_id' => $otherRestaurant->id,
        ]);
        $otherImage = MenuItemImage::factory()->create([
            'tenant_id' => $otherItem->tenant_id,
            'menu_item_id' => $otherItem->id,
        ]);
        $this->actingAs($user);

        $this->from("/{$tenant->slug}/menu/items/{$item->public_id}/edit")
            ->put("/{$tenant->slug}/menu/items/{$item->public_id}", [
                'name' => $item->name,
                'category_id' => $category->id,
                'base_price' => $item->base_price,
                'removed_image_ids' => [$otherImage->public_id],
            ])->assertRedirect("/{$tenant->slug}/menu/items/{$item->public_id}/edit")
            ->assertSessionHasErrors('removed_image_ids.0');
    }

    public function test_owner_can_update_settings(): void
    {
        [$tenant, , $user] = $this->workspace();
        $this->actingAs($user);

        $hours = [];
        foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $day) {
            $hours[$day] = ['open' => '09:00', 'close' => '22:00'];
        }

        $this->put("/{$tenant->slug}/settings", [
            'address_line' => '12 Main St',
            'city' => 'Dar es Salaam',
            'currency' => 'TZS',
            'business_hours' => $hours,
            'tax_enabled' => 1,
            'tax_rate' => 18,
            'tax_inclusive' => 1,
            'service_charge_enabled' => 1,
            'service_charge_rate' => 5,
            'default_order_type' => 'dine_in',
            'locale' => 'sw',
        ])->assertRedirect(route('settings.edit', ['tenant' => $tenant->slug]));

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenant->id,
            'setting_key' => 'tax_rate',
        ]);
        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenant->id,
            'setting_key' => 'locale',
        ]);
    }

    public function test_category_with_items_cannot_be_deleted(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $this->actingAs($user);

        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
        ]);
        MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
        ]);

        $this->delete("/{$tenant->slug}/menu/categories/{$category->public_id}")
            ->assertRedirect(route('menu.categories.index', ['tenant' => $tenant->slug]));

        $this->assertNull(
            MenuCategory::withoutGlobalScope(TenantScope::class)
                ->withTrashed()
                ->whereKey($category->id)
                ->value('deleted_at'),
        );
    }

    public function test_cross_tenant_category_cannot_be_edited(): void
    {
        [$tenantA, , $userA] = $this->workspace();
        [$tenantB, $restaurantB] = $this->workspace();
        $categoryB = MenuCategory::factory()->create([
            'tenant_id' => $tenantB->id,
            'restaurant_id' => $restaurantB->id,
        ]);

        $this->actingAs($userA)
            ->get("/{$tenantA->slug}/menu/categories/{$categoryB->public_id}/edit")
            ->assertNotFound();
    }

    public function test_cashier_can_view_menu_but_cannot_manage_or_open_settings(): void
    {
        [$tenant] = $this->workspace();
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

        $this->get("/{$tenant->slug}/menu/categories")->assertOk();
        $this->get("/{$tenant->slug}/menu/items")->assertOk();
        $this->get("/{$tenant->slug}/settings")->assertForbidden();
        $this->post("/{$tenant->slug}/menu/categories", ['name' => 'X'])
            ->assertForbidden();
    }

    public function test_validation_rejects_invalid_modifier_limits_and_category(): void
    {
        [$tenant, , $user] = $this->workspace();
        $this->actingAs($user);

        $this->from("/{$tenant->slug}/menu/modifiers/create")
            ->post("/{$tenant->slug}/menu/modifiers", [
                'name' => 'Bad Group',
                'selection_type' => 'single',
                'min_select' => 5,
                'max_select' => 2,
            ])->assertRedirect("/{$tenant->slug}/menu/modifiers/create")
            ->assertSessionHasErrors('max_select');

        $this->from("/{$tenant->slug}/menu/items/create")
            ->post("/{$tenant->slug}/menu/items", [
                'name' => 'Ghost Item',
                'category_id' => 999999,
                'base_price' => 1000,
            ])->assertRedirect("/{$tenant->slug}/menu/items/create")
            ->assertSessionHasErrors('category_id');
    }
}
