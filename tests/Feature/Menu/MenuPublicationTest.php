<?php

namespace Tests\Feature\Menu;

use App\Enums\TenantStatus;
use App\Http\Controllers\Restaurant\MenuItemController;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BranchMenuAvailability;
use App\Models\BranchMenuPublication;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemImage;
use App\Models\QrToken;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Menu\MenuPublicationService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MenuPublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);

        if (! Route::has('menu.items.publish')) {
            Route::post('/{tenant}/menu/items/{item}/publish', [MenuItemController::class, 'publish'])
                ->middleware(['web', 'auth', 'tenant.workspace'])
                ->name('menu.items.publish');
        }
        if (! Route::has('menu.items.gallery.reorder')) {
            Route::post('/{tenant}/menu/items/{item}/gallery/reorder', [MenuItemController::class, 'reorderGallery'])
                ->middleware(['web', 'auth', 'tenant.workspace'])
                ->name('menu.items.gallery.reorder');
        }
        if (! Route::has('menu.items.gallery.primary')) {
            Route::post('/{tenant}/menu/items/{item}/gallery/{image}/primary', [MenuItemController::class, 'setPrimaryImage'])
                ->middleware(['web', 'auth', 'tenant.workspace'])
                ->name('menu.items.gallery.primary');
        }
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
            Role::where('slug', $roleSlug)->firstOrFail(),
            ['tenant_id' => $tenant->id],
        );

        return [$tenant, $restaurant, $user, $membership];
    }

    private function branchFor(Tenant $tenant, Restaurant $restaurant, string $name): Branch
    {
        return Branch::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'name' => $name,
            'code' => strtoupper(substr($name, 0, 3)).rand(100, 999),
            'slug' => str($name)->slug()->toString().'-'.rand(100, 999),
            'is_active' => true,
        ]);
    }

    private function categoryFor(Tenant $tenant, Restaurant $restaurant): MenuCategory
    {
        return MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'name' => 'Mains',
            'is_active' => true,
        ]);
    }

    public function test_publish_to_selected_branches_marks_only_those_branches(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $firstBranch = $this->branchFor($tenant, $restaurant, 'First');
        $secondBranch = $this->branchFor($tenant, $restaurant, 'Second');
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $this->categoryFor($tenant, $restaurant)->id,
            'name' => 'Selected Item',
            'base_price' => 1000,
            'is_active' => true,
        ]);
        $service = app(MenuPublicationService::class);

        $publications = $service->publish($tenant, [$item->id], [$firstBranch->id], $user);

        $this->assertCount(1, $publications);
        $this->assertDatabaseHas('branch_menu_publications', [
            'tenant_id' => $tenant->id,
            'branch_id' => $firstBranch->id,
            'menu_item_id' => $item->id,
            'publication_status' => 'published',
            'sync_status' => 'pending',
            'published_by' => $user->id,
        ]);
        $this->assertSame(0, BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $secondBranch->id)
            ->where('menu_item_id', $item->id)
            ->count());
        $this->assertNotNull(BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('branch_id', $firstBranch->id)
            ->where('menu_item_id', $item->id)
            ->value('published_at'));
    }

    public function test_publish_to_all_branches_preserves_overrides_and_existing_metadata(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $firstBranch = $this->branchFor($tenant, $restaurant, 'First');
        $secondBranch = $this->branchFor($tenant, $restaurant, 'Second');
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $this->categoryFor($tenant, $restaurant)->id,
            'name' => 'All Branch Item',
            'base_price' => 2000,
            'is_active' => true,
        ]);
        $override = BranchMenuAvailability::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $firstBranch->id,
            'menu_item_id' => $item->id,
            'is_available' => true,
            'price_override' => 15000,
        ]);
        $existing = BranchMenuPublication::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $secondBranch->id,
            'menu_item_id' => $item->id,
            'publication_status' => 'draft',
            'sync_status' => 'synced',
            'selected_fields' => ['name' => true],
            'metadata' => ['channel' => 'qr'],
        ]);
        $service = app(MenuPublicationService::class);

        $service->publish(
            tenant: $tenant,
            menuItemIds: [$item->id],
            branchIds: null,
            publishedBy: $user,
            selectedFields: ['price' => true],
            metadata: ['source' => 'api'],
        );

        $this->assertDatabaseHas('branch_menu_publications', [
            'tenant_id' => $tenant->id,
            'branch_id' => $firstBranch->id,
            'menu_item_id' => $item->id,
            'publication_status' => 'published',
        ]);
        $refreshed = $existing->refresh();
        $this->assertSame('published', $refreshed->publication_status);
        $this->assertSame(['name' => true, 'price' => true], $refreshed->selected_fields);
        $this->assertSame(['channel' => 'qr', 'source' => 'api'], $refreshed->metadata);
        $this->assertSame('15000.00', (string) $override->refresh()->price_override);
    }

    public function test_unpublish_writes_audit_history_and_service_returns_it(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $branch = $this->branchFor($tenant, $restaurant, 'Main');
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $this->categoryFor($tenant, $restaurant)->id,
            'name' => 'Audited Item',
            'base_price' => 3000,
            'is_active' => true,
        ]);
        $service = app(MenuPublicationService::class);

        $service->publish($tenant, [$item->id], [$branch->id], $user);
        $service->unpublish($tenant, [$item->id], [$branch->id], $user);

        $events = AuditLog::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('entity_id', (string) $item->id)
            ->orderBy('id')
            ->pluck('event')
            ->all();
        $this->assertSame(['menu.published', 'menu.unpublished'], $events);

        $history = $service->history($tenant, $item->id);
        $this->assertCount(2, $history);
        $this->assertSame('menu.unpublished', $history->first()->event);
        $this->assertSame('unpublished', BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('branch_id', $branch->id)
            ->where('menu_item_id', $item->id)
            ->value('publication_status'));
    }

    public function test_store_creates_pending_publications_and_update_marks_sync_pending(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $firstBranch = $this->branchFor($tenant, $restaurant, 'First');
        $secondBranch = $this->branchFor($tenant, $restaurant, 'Second');
        $category = $this->categoryFor($tenant, $restaurant);
        $service = app(MenuPublicationService::class);
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/menu/items", [
            'name' => 'Pending Item',
            'category_id' => $category->id,
            'base_price' => 4000,
            'is_available' => 1,
            'is_active' => 1,
        ])->assertRedirect(route('menu.items.index', ['tenant' => $tenant->slug]));

        $item = MenuItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('name', 'Pending Item')
            ->firstOrFail();
        $this->assertSame(2, BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('menu_item_id', $item->id)
            ->where('publication_status', 'draft')
            ->where('sync_status', 'pending')
            ->count());

        $publication = BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $firstBranch->id)
            ->where('menu_item_id', $item->id)
            ->firstOrFail();
        $service->markSynced($publication);

        $this->put("/{$tenant->slug}/menu/items/{$item->public_id}", [
            'name' => 'Pending Item',
            'category_id' => $category->id,
            'base_price' => 4000,
            'is_available' => 1,
            'is_active' => 1,
        ])->assertRedirect(route('menu.items.index', ['tenant' => $tenant->slug]));

        $this->assertSame('draft', $publication->refresh()->publication_status);
        $this->assertSame('pending', $publication->sync_status);
        $this->assertTrue(BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $secondBranch->id)
            ->where('menu_item_id', $item->id)
            ->exists());
    }

    public function test_public_menu_and_cart_hide_unpublished_items(): void
    {
        [$tenant, $restaurant] = $this->workspace();
        $branch = $this->branchFor($tenant, $restaurant, 'Dine In');
        $category = $this->categoryFor($tenant, $restaurant);
        $visible = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Visible Dish',
            'base_price' => 5000,
            'is_active' => true,
            'is_available' => true,
        ]);
        $hidden = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Hidden Dish',
            'base_price' => 6000,
            'is_active' => true,
            'is_available' => true,
        ]);
        BranchMenuPublication::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'menu_item_id' => $hidden->id,
            'publication_status' => 'unpublished',
            'sync_status' => 'synced',
        ]);
        [, $rawToken] = QrToken::issue([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'token_type' => 'branch',
        ]);

        $this->get("/menu/{$rawToken}")
            ->assertOk()
            ->assertSee('Visible Dish')
            ->assertDontSee('Hidden Dish');

        $this->post("/menu/{$rawToken}/cart/add", ['menu_item_id' => $hidden->id, 'quantity' => 1])
            ->assertSessionHas('error');
        $this->assertTrue(BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('menu_item_id', $visible->id)
            ->doesntExist());
    }

    public function test_gallery_alt_text_reorder_and_primary_image_actions_persist(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $category = $this->categoryFor($tenant, $restaurant);
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Gallery Item',
            'base_price' => 7000,
            'is_active' => true,
        ]);
        $firstImage = MenuItemImage::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'menu_item_id' => $item->id,
            'path' => 'menu/items/first.jpg',
            'alt_text' => 'Old alt',
            'sort_order' => 1,
        ]);
        $secondImage = MenuItemImage::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'menu_item_id' => $item->id,
            'path' => 'menu/items/second.jpg',
            'sort_order' => 2,
        ]);
        $this->actingAs($user);

        $this->put("/{$tenant->slug}/menu/items/{$item->public_id}", [
            'name' => $item->name,
            'category_id' => $category->id,
            'base_price' => $item->base_price,
            'gallery_alt_text' => [$firstImage->public_id => 'Updated alt'],
        ])->assertRedirect(route('menu.items.index', ['tenant' => $tenant->slug]));

        $this->post("/{$tenant->slug}/menu/items/{$item->public_id}/gallery/reorder", [
            'image_ids' => [$secondImage->public_id, $firstImage->public_id],
        ])->assertRedirect();

        $this->post("/{$tenant->slug}/menu/items/{$item->public_id}/gallery/{$secondImage->public_id}/primary")
            ->assertRedirect();

        $this->assertSame('Updated alt', $firstImage->refresh()->alt_text);
        $this->assertSame(1, $secondImage->refresh()->sort_order);
        $this->assertSame(2, $firstImage->sort_order);
        $this->assertTrue($secondImage->is_primary);
        $this->assertFalse($firstImage->is_primary);
        $this->assertSame('menu/items/second.jpg', $item->refresh()->image_path);
    }
}
