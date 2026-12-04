<?php

namespace Tests\Feature\Api;

use App\Enums\TenantStatus;
use App\Http\Controllers\Api\BranchMenuController;
use App\Models\Branch;
use App\Models\BranchMenuPublication;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BranchMenuApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);

        if (! Route::has('api.tenant.branches.menu.show')) {
            Route::prefix('api/v1/tenant')
                ->middleware(['web', 'auth'])
                ->withoutMiddleware([SubstituteBindings::class])
                ->group(function () {
                    Route::get('/branches/{branch}/menu', [BranchMenuController::class, 'show'])
                        ->name('api.tenant.branches.menu.show');
                    Route::post('/branches/{branch}/menu/publish', [BranchMenuController::class, 'publish'])
                        ->name('api.tenant.branches.menu.publish');
                    Route::get('/branches/{branch}/menu/publications', [BranchMenuController::class, 'publications'])
                        ->name('api.tenant.branches.menu.publications');
                });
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

    private function menuUrl(Branch $branch, string $suffix = ''): string
    {
        return "/api/v1/tenant/branches/{$branch->public_id}/menu{$suffix}";
    }

    public function test_returns_401_when_request_is_unauthenticated(): void
    {
        [$tenant, $restaurant] = $this->workspace();
        $branch = $this->branchFor($tenant, $restaurant, 'Main');

        $this->getJson($this->menuUrl($branch))->assertUnauthorized();
    }

    public function test_returns_published_menu_items_for_own_branch(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $branch = $this->branchFor($tenant, $restaurant, 'Main');
        $category = MenuCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);
        $visible = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'API Visible',
            'is_active' => true,
        ]);
        $hidden = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'API Hidden',
            'is_active' => true,
        ]);
        BranchMenuPublication::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'menu_item_id' => $visible->id,
            'publication_status' => 'published',
            'sync_status' => 'synced',
        ]);
        BranchMenuPublication::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'menu_item_id' => $hidden->id,
            'publication_status' => 'unpublished',
            'sync_status' => 'synced',
        ]);

        $this->actingAs($user)
            ->getJson($this->menuUrl($branch))
            ->assertOk()
            ->assertJsonPath('branch.public_id', $branch->public_id)
            ->assertJsonCount(1, 'categories.0.items')
            ->assertJsonPath('categories.0.items.0.name', 'API Visible')
            ->assertJsonPath('categories.0.items.0.publication_status', 'published')
            ->assertJsonMissing(['name' => 'API Hidden']);
    }

    public function test_returns_404_for_branch_of_another_tenant(): void
    {
        [$tenant, , $user] = $this->workspace();
        [$otherTenant, $otherRestaurant] = $this->workspace();
        $otherBranch = $this->branchFor($otherTenant, $otherRestaurant, 'Foreign');

        $this->actingAs($user)
            ->getJson($this->menuUrl($otherBranch))
            ->assertNotFound();

        $this->assertSame(0, BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->count());
    }

    public function test_cashier_can_read_menu_but_cannot_publish(): void
    {
        [$tenant, $restaurant] = $this->workspace();
        $branch = $this->branchFor($tenant, $restaurant, 'Main');
        $cashier = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $cashier->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', 'cashier')->firstOrFail(),
            ['tenant_id' => $tenant->id],
        );
        $membership->branches()->attach($branch->id, ['tenant_id' => $tenant->id]);
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => MenuCategory::factory()->create([
                'tenant_id' => $tenant->id,
                'restaurant_id' => $restaurant->id,
            ])->id,
            'is_active' => true,
        ]);

        $this->actingAs($cashier)->getJson($this->menuUrl($branch))->assertOk();

        $this->actingAs($cashier)
            ->postJson($this->menuUrl($branch, '/publish'), ['menu_item_ids' => [$item->id]])
            ->assertForbidden();

        $this->assertSame(0, BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('menu_item_id', $item->id)
            ->where('publication_status', 'published')
            ->count());
    }

    public function test_publish_publishes_selected_items_and_exposes_publications_history(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        $branch = $this->branchFor($tenant, $restaurant, 'Main');
        $item = MenuItem::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'category_id' => MenuCategory::factory()->create([
                'tenant_id' => $tenant->id,
                'restaurant_id' => $restaurant->id,
            ])->id,
            'is_active' => true,
        ]);
        BranchMenuPublication::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'publication_status' => 'draft',
            'sync_status' => 'pending',
        ]);

        $this->actingAs($user)
            ->postJson($this->menuUrl($branch, '/publish'), [
                'menu_item_ids' => [$item->id],
                'selected_fields' => ['name' => true],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('published', 1)
            ->assertJsonPath('publications.0.publication_status', 'published');

        $this->assertDatabaseHas('branch_menu_publications', [
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'publication_status' => 'published',
        ]);

        $this->actingAs($user)
            ->getJson($this->menuUrl($branch, '/publications'))
            ->assertOk()
            ->assertJsonCount(1, 'publications')
            ->assertJsonPath('history.0.event', 'menu.published');
    }

    public function test_publish_rejects_menu_item_ids_from_another_tenant(): void
    {
        [$tenant, $restaurant, $user] = $this->workspace();
        [, $otherRestaurant] = $this->workspace();
        $branch = $this->branchFor($tenant, $restaurant, 'Main');
        $foreignItem = MenuItem::factory()->create([
            'tenant_id' => $otherRestaurant->tenant_id,
            'restaurant_id' => $otherRestaurant->id,
            'category_id' => MenuCategory::factory()->create([
                'tenant_id' => $otherRestaurant->tenant_id,
                'restaurant_id' => $otherRestaurant->id,
            ])->id,
        ]);

        $this->actingAs($user)
            ->postJson($this->menuUrl($branch, '/publish'), ['menu_item_ids' => [$foreignItem->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('menu_item_ids.0');
    }
}
