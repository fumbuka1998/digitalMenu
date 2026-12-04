<?php

namespace Tests\Feature\Menu;

use App\Enums\OrderStatus;
use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\DiningTable;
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

class TableManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: Branch, 2: User}
     */
    private function workspace(string $roleSlug = 'owner'): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', $roleSlug)->first(),
            ['tenant_id' => $tenant->id],
        );

        return [$tenant, $branch, $user];
    }

    public function test_owner_can_view_and_manage_tables(): void
    {
        [$tenant, $branch, $user] = $this->workspace();
        $this->actingAs($user);

        $this->get("/{$tenant->slug}/tables")->assertOk();

        $this->post("/{$tenant->slug}/tables", [
            'branch_id' => $branch->id,
            'table_number' => 'T1',
            'capacity' => 4,
            'area' => 'Indoor',
            'status' => 'available',
        ])->assertRedirect(route('tables.index', ['tenant' => $tenant->slug]));

        $table = DiningTable::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('table_number', 'T1')
            ->firstOrFail();

        $this->get("/{$tenant->slug}/tables/{$table->public_id}/edit")->assertOk();

        $this->put("/{$tenant->slug}/tables/{$table->public_id}", [
            'branch_id' => $branch->id,
            'table_number' => 'T1A',
            'capacity' => 6,
            'area' => 'Terrace',
            'status' => 'reserved',
            'is_active' => 1,
        ])->assertRedirect(route('tables.index', ['tenant' => $tenant->slug]));

        $this->assertSame('T1A', $table->fresh()->table_number);
    }

    public function test_cashier_cannot_manage_tables_without_permission(): void
    {
        [$tenant] = $this->workspace('cashier');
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
        // cashier has tables.view? check permissions - create 403 expected, view may be 200/403 depending
        $this->post("/{$tenant->slug}/tables", [
            'branch_id' => 1,
            'table_number' => 'X',
            'status' => 'available',
        ])->assertForbidden();
    }

    public function test_cross_tenant_table_is_not_reachable(): void
    {
        [$tenantA, , $userA] = $this->workspace();
        [$tenantB, $branchB] = $this->workspace();
        $tableB = DiningTable::factory()->create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
        ]);

        $this->actingAs($userA)
            ->get("/{$tenantA->slug}/tables/{$tableB->public_id}/edit")
            ->assertNotFound();
    }

    public function test_owner_can_open_and_close_table_session(): void
    {
        [$tenant, $branch, $user] = $this->workspace();
        $this->actingAs($user);
        $table = DiningTable::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
        ]);

        $this->post("/{$tenant->slug}/tables/{$table->public_id}/sessions/open", ['guest_count' => 4])
            ->assertRedirect(route('tables.index', ['tenant' => $tenant->slug]));

        $session = TableSession::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('dining_table_id', $table->id)
            ->firstOrFail();
        $this->assertSame('open', $session->status);
        $this->assertSame(4, $session->guest_count);
        $this->assertSame('occupied', $table->fresh()->status->value);

        $this->post("/{$tenant->slug}/table-sessions/{$session->public_id}/close")
            ->assertRedirect(route('tables.index', ['tenant' => $tenant->slug]));

        $this->assertSame('closed', $session->fresh()->status);
        $this->assertSame('available', $table->fresh()->status->value);
    }

    public function test_owner_cannot_close_session_with_unsettled_order(): void
    {
        [$tenant, $branch, $user] = $this->workspace();
        $this->actingAs($user);
        $table = DiningTable::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
        ]);

        $this->post("/{$tenant->slug}/tables/{$table->public_id}/sessions/open")
            ->assertRedirect(route('tables.index', ['tenant' => $tenant->slug]));

        $session = TableSession::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('dining_table_id', $table->id)
            ->firstOrFail();

        Order::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'table_session_id' => $session->id,
            'dining_table_id' => $table->id,
            'status' => OrderStatus::Served->value,
            'balance_due' => 500,
        ]);

        $this->post("/{$tenant->slug}/table-sessions/{$session->public_id}/close")
            ->assertSessionHasErrors(['session']);

        $this->assertSame('open', $session->fresh()->status);
        $this->assertSame('occupied', $table->fresh()->status->value);
    }

    public function test_qr_can_be_generated_revoked_and_downloaded(): void
    {
        [$tenant, $branch, $user] = $this->workspace();
        $this->actingAs($user);

        $table = DiningTable::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
        ]);

        $resp = $this->post("/{$tenant->slug}/tables/{$table->public_id}/qr/generate");
        $resp->assertRedirect(route('tables.index', ['tenant' => $tenant->slug]));
        $resp->assertSessionHas('new_qr_url');

        $this->assertDatabaseHas('qr_tokens', [
            'dining_table_id' => $table->id,
            'status' => 'active',
        ]);

        $this->get("/{$tenant->slug}/tables/{$table->public_id}/qr/download")
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml');

        $this->get("/{$tenant->slug}/tables/{$table->public_id}/qr/print")
            ->assertOk()
            ->assertSee('Scan to view menu');

        $this->post("/{$tenant->slug}/tables/{$table->public_id}/qr/revoke")
            ->assertRedirect(route('tables.index', ['tenant' => $tenant->slug]));

        $this->assertDatabaseMissing('qr_tokens', [
            'dining_table_id' => $table->id,
            'status' => 'active',
        ]);
    }
}
