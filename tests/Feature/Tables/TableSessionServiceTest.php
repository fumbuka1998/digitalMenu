<?php

namespace Tests\Feature\Tables;

use App\Enums\OrderStatus;
use App\Enums\TableStatus;
use App\Enums\TenantStatus;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\TableSession;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tables\TableSessionService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TableSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: Branch, 2: User, 3: TableSessionService}
     */
    private function workspace(): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', 'owner')->firstOrFail(),
            ['tenant_id' => $tenant->id],
        );
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
        ]);

        app(TenantContext::class)->set($tenant, $membership);
        $this->actingAs($user);

        return [$tenant, $branch, $user, app(TableSessionService::class)];
    }

    private function table(Tenant $tenant, Branch $branch, string $number): DiningTable
    {
        return DiningTable::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'table_number' => $number,
        ]);
    }

    private function order(Tenant $tenant, Branch $branch, TableSession $session, DiningTable $table, string $status = 'served', float $balanceDue = 0): Order
    {
        return Order::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'table_session_id' => $session->id,
            'dining_table_id' => $table->id,
            'status' => $status,
            'balance_due' => $balanceDue,
            'grand_total' => 1000,
        ]);
    }

    public function test_open_rejects_second_active_session_on_same_table(): void
    {
        [$tenant, $branch, $user, $service] = $this->workspace();
        $table = $this->table($tenant, $branch, 'T1');
        $service->open($table, $user);

        try {
            $service->open($table, $user);
            $this->fail('A second open session should not be allowed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('table', $exception->errors());
        }

        $this->assertSame(1, TableSession::query()->where('dining_table_id', $table->id)->count());
    }

    public function test_move_changes_table_and_keeps_session(): void
    {
        [$tenant, $branch, $user, $service] = $this->workspace();
        $source = $this->table($tenant, $branch, 'T1');
        $target = $this->table($tenant, $branch, 'T2');
        $session = $service->open($source, $user);
        $order = $this->order($tenant, $branch, $session, $source);

        $moved = $service->move($session, $target, $user);

        $this->assertSame($target->id, $moved->dining_table_id);
        $this->assertSame($target->id, $order->fresh()->dining_table_id);
        $this->assertSame($session->id, $order->fresh()->table_session_id);
        $this->assertSame(TableStatus::Available->value, $source->fresh()->status->value);
        $this->assertSame(TableStatus::Occupied->value, $target->fresh()->status->value);
        $this->assertSame(1, AuditLog::query()->where('event', 'table_session.moved')->count());
    }

    public function test_transfer_moves_orders_to_a_new_session_on_target_table(): void
    {
        [$tenant, $branch, $user, $service] = $this->workspace();
        $sourceTable = $this->table($tenant, $branch, 'T1');
        $targetTable = $this->table($tenant, $branch, 'T2');
        $session = $service->open($sourceTable, $user, ['guest_count' => 3]);
        $order = $this->order($tenant, $branch, $session, $sourceTable);

        $result = $service->transfer($session, $targetTable, null, $user);

        $this->assertSame('closed', $result['source']->status);
        $this->assertSame('open', $result['target']->status);
        $this->assertSame($result['target']->id, $order->fresh()->table_session_id);
        $this->assertSame($targetTable->id, $order->fresh()->dining_table_id);
        $this->assertSame($session->id, $result['target']->transferred_from_session_id);
        $this->assertSame($result['target']->id, $result['source']->transferred_to_session_id);
        $this->assertSame(TableStatus::Available->value, $sourceTable->fresh()->status->value);
        $this->assertSame(1, AuditLog::query()->where('event', 'table_session.transferred')->count());
    }

    public function test_merge_moves_orders_from_other_session_into_target(): void
    {
        [$tenant, $branch, $user, $service] = $this->workspace();
        $targetTable = $this->table($tenant, $branch, 'T1');
        $otherTable = $this->table($tenant, $branch, 'T2');
        $target = $service->open($targetTable, $user, ['guest_count' => 2]);
        $other = $service->open($otherTable, $user, ['guest_count' => 3]);
        $order = $this->order($tenant, $branch, $other, $otherTable);

        $merged = $service->merge($target, $other, $user);

        $this->assertSame($target->id, $merged->id);
        $this->assertSame($target->id, $order->fresh()->table_session_id);
        $this->assertSame($targetTable->id, $order->fresh()->dining_table_id);
        $this->assertSame('closed', $other->fresh()->status);
        $this->assertSame($other->id, $merged->merged_from_session_id);
        $this->assertSame(5, $merged->guest_count);
        $this->assertSame(TableStatus::Available->value, $otherTable->fresh()->status->value);
        $this->assertSame(1, AuditLog::query()->where('event', 'table_session.merged')->count());
    }

    public function test_close_is_blocked_by_unpaid_or_unfinished_orders_and_logs_transitions(): void
    {
        [$tenant, $branch, $user, $service] = $this->workspace();
        $table = $this->table($tenant, $branch, 'T1');
        $session = $service->open($table, $user);
        $unpaid = $this->order($tenant, $branch, $session, $table, OrderStatus::Served->value, 500);
        $unfinished = $this->order($tenant, $branch, $session, $table, OrderStatus::Preparing->value, 0);
        $this->order($tenant, $branch, $session, $table, OrderStatus::Cancelled->value, 900);

        try {
            $service->close($session, $user);
            $this->fail('A session with unsettled orders should not close.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('session', $exception->errors());
        }

        $this->assertSame('open', $session->fresh()->status);
        $this->assertSame(TableStatus::Occupied->value, $table->fresh()->status->value);

        $unpaid->update(['balance_due' => 0]);
        $unfinished->update(['status' => OrderStatus::Completed->value]);
        $closed = $service->close($session, $user);

        $this->assertSame('closed', $closed->status);
        $this->assertSame(TableStatus::Available->value, $table->fresh()->status->value);
        $this->assertSame(1, AuditLog::query()->where('event', 'table_session.closing')->count());
        $this->assertSame(1, AuditLog::query()->where('event', 'table_session.closed')->count());
    }
}
