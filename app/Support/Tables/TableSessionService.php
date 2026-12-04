<?php

namespace App\Support\Tables;

use App\Enums\OrderStatus;
use App\Enums\TableSessionStatus;
use App\Enums\TableStatus;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TableSessionService
{
    public function __construct(protected TenantContext $context) {}

    /**
     * @param  array{guest_count?:?int,notes?:?string}  $data
     */
    public function open(DiningTable $table, ?User $actor, array $data = []): TableSession
    {
        $this->assertTenantOwned($table->tenant_id);

        return DB::transaction(function () use ($table, $actor, $data): TableSession {
            $this->assertNoOpenSession($table);
            $session = $this->createSession($table, $actor, $data);
            $this->occupyTable($table);

            return $session;
        });
    }

    public function close(TableSession $session, ?User $actor): TableSession
    {
        $this->assertTenantOwned($session->tenant_id);

        return DB::transaction(function () use ($session, $actor): TableSession {
            $current = $this->lockSession($session);

            if ($current->isSettled()) {
                throw ValidationException::withMessages([
                    'session' => 'This session is already closed or cancelled.',
                ]);
            }

            $unsettledOrders = Order::query()
                ->where('table_session_id', $current->id)
                ->whereNotIn('status', [
                    OrderStatus::Cancelled->value,
                    OrderStatus::Rejected->value,
                ])
                ->get(['id', 'order_number', 'status', 'balance_due']);

            $blockers = $unsettledOrders->filter(fn (Order $order): bool => ! $this->isOrderSettled($order));

            if ($blockers->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'session' => 'All linked orders must be served or completed and fully paid before closing.',
                ]);
            }

            $current->update(['status' => TableSessionStatus::Closing->value]);
            $this->audit('table_session.closing', $current, ['status' => TableSessionStatus::Open->value], ['status' => TableSessionStatus::Closing->value]);

            $current->update([
                'status' => TableSessionStatus::Closed->value,
                'closed_by' => $actor?->id,
                'closed_at' => now(),
            ]);
            $this->audit('table_session.closed', $current, ['status' => TableSessionStatus::Closing->value], ['status' => TableSessionStatus::Closed->value]);

            $this->releaseTableIfIdle($current->diningTable);

            return $current->fresh();
        });
    }

    public function move(TableSession $session, DiningTable $targetTable, ?User $actor): TableSession
    {
        $this->assertTenantOwned($session->tenant_id);
        $this->assertTenantOwned($targetTable->tenant_id);
        $this->assertSameBranch($session, $targetTable);

        return DB::transaction(function () use ($session, $targetTable): TableSession {
            $current = $this->lockSession($session);
            $this->assertOpen($current);

            if ($current->dining_table_id === $targetTable->id) {
                throw ValidationException::withMessages([
                    'target_table_id' => 'Choose a different table.',
                ]);
            }

            $this->assertNoOpenSession($targetTable, $current->id);
            $previousTable = $current->diningTable;
            $before = ['dining_table_id' => $current->dining_table_id];

            $current->update(['dining_table_id' => $targetTable->id]);
            Order::query()
                ->where('table_session_id', $current->id)
                ->update(['dining_table_id' => $targetTable->id]);

            $this->occupyTable($targetTable);
            $this->releaseTableIfIdle($previousTable);
            $this->audit('table_session.moved', $current, $before, ['dining_table_id' => $targetTable->id]);

            return $current->fresh();
        });
    }

    /**
     * @return array{source: TableSession, target: TableSession}
     */
    public function transfer(TableSession $session, DiningTable $targetTable, ?TableSession $targetSession, ?User $actor): array
    {
        $this->assertTenantOwned($session->tenant_id);
        $this->assertTenantOwned($targetTable->tenant_id);
        $this->assertSameBranch($session, $targetTable);

        return DB::transaction(function () use ($session, $targetTable, $targetSession, $actor): array {
            $source = $this->lockSession($session);
            $this->assertOpen($source);

            if ($source->dining_table_id === $targetTable->id && $targetSession === null) {
                throw ValidationException::withMessages([
                    'target_table_id' => 'Choose a different table.',
                ]);
            }

            $previousTable = $source->diningTable;

            if (! $targetSession) {
                $this->assertNoOpenSession($targetTable, $source->id);
            }

            $target = $targetSession
                ? $this->resolveTargetSession($targetSession, $targetTable)
                : $this->createSession($targetTable, $actor, [
                    'guest_count' => $source->guest_count,
                    'notes' => $source->notes,
                ]);

            $transferredAt = now();
            Order::query()
                ->where('table_session_id', $source->id)
                ->update([
                    'table_session_id' => $target->id,
                    'dining_table_id' => $target->dining_table_id,
                ]);

            $source->update([
                'status' => TableSessionStatus::Closed->value,
                'transferred_to_session_id' => $target->id,
                'transferred_by_user_id' => $actor?->id,
                'transferred_at' => $transferredAt,
            ]);
            $target->update([
                'transferred_from_session_id' => $source->id,
                'transferred_by_user_id' => $actor?->id,
                'transferred_at' => $transferredAt,
            ]);

            $this->occupyTable($targetTable);
            $this->releaseTableIfIdle($previousTable);
            $this->audit('table_session.transferred', $source, ['status' => TableSessionStatus::Open->value], ['status' => TableSessionStatus::Closed->value, 'transferred_to_session_id' => $target->id]);
            $this->audit('table_session.orders_received', $target, null, ['transferred_from_session_id' => $source->id]);

            return ['source' => $source->fresh(), 'target' => $target->fresh()];
        });
    }

    public function merge(TableSession $session, TableSession $otherSession, ?User $actor): TableSession
    {
        $this->assertTenantOwned($session->tenant_id);
        $this->assertTenantOwned($otherSession->tenant_id);

        return DB::transaction(function () use ($session, $otherSession, $actor): TableSession {
            $target = $this->lockSession($session);
            $other = $this->lockSession($otherSession);
            $this->assertOpen($target);
            $this->assertOpen($other);

            if ($target->id === $other->id || $target->branch_id !== $other->branch_id) {
                throw ValidationException::withMessages([
                    'source_session_public_id' => 'Select a different open session in the same branch.',
                ]);
            }

            $otherTable = $other->diningTable;
            $mergedAt = now();

            Order::query()
                ->where('table_session_id', $other->id)
                ->update([
                    'table_session_id' => $target->id,
                    'dining_table_id' => $target->dining_table_id,
                ]);

            $other->update([
                'status' => TableSessionStatus::Closed->value,
                'transferred_to_session_id' => $target->id,
                'transferred_by_user_id' => $actor?->id,
                'transferred_at' => $mergedAt,
            ]);
            $target->update([
                'merged_from_session_id' => $other->id,
                'guest_count' => (int) $target->guest_count + (int) $other->guest_count,
                'transferred_by_user_id' => $actor?->id,
                'transferred_at' => $mergedAt,
            ]);

            $this->occupyTable($target->diningTable);
            $this->releaseTableIfIdle($otherTable);
            $this->audit('table_session.merged', $target, null, ['merged_from_session_id' => $other->id]);
            $this->audit('table_session.merged_into', $other, ['status' => TableSessionStatus::Open->value], ['status' => TableSessionStatus::Closed->value, 'transferred_to_session_id' => $target->id]);

            return $target->fresh();
        });
    }

    protected function createSession(DiningTable $table, ?User $actor, array $data): TableSession
    {
        $session = TableSession::create([
            'tenant_id' => $table->tenant_id,
            'branch_id' => $table->branch_id,
            'dining_table_id' => $table->id,
            'session_number' => 'TS-'.now()->format('YmdHis').'-'.$table->id.'-'.Str::upper(Str::random(4)),
            'status' => TableSessionStatus::Open->value,
            'guest_count' => isset($data['guest_count']) ? (int) $data['guest_count'] : null,
            'opened_by' => $actor?->id,
            'opened_at' => now(),
            'notes' => $data['notes'] ?? null,
        ]);

        $this->audit('table_session.opened', $session, null, [
            'dining_table_id' => $table->id,
            'status' => TableSessionStatus::Open->value,
            'guest_count' => $session->guest_count,
        ]);

        return $session;
    }

    protected function resolveTargetSession(TableSession $targetSession, DiningTable $targetTable): TableSession
    {
        $this->assertTenantOwned($targetSession->tenant_id);

        $target = TableSession::query()
            ->whereKey($targetSession->id)
            ->where('dining_table_id', $targetTable->id)
            ->where('status', TableSessionStatus::Open->value)
            ->lockForUpdate()
            ->first();

        if (! $target) {
            throw ValidationException::withMessages([
                'target_session_public_id' => 'The target table must have an open session.',
            ]);
        }

        return $target;
    }

    protected function lockSession(TableSession $session): TableSession
    {
        $locked = TableSession::query()
            ->whereKey($session->id)
            ->lockForUpdate()
            ->first();

        if (! $locked) {
            throw ValidationException::withMessages([
                'session' => 'This session no longer exists.',
            ]);
        }

        return $locked;
    }

    protected function assertOpen(TableSession $session): void
    {
        if (! $session->isOpen()) {
            throw ValidationException::withMessages([
                'session' => 'This session is not open.',
            ]);
        }
    }

    protected function assertNoOpenSession(DiningTable $table, ?int $exceptSessionId = null): void
    {
        $query = TableSession::query()
            ->where('dining_table_id', $table->id)
            ->where('status', TableSessionStatus::Open->value);

        if ($exceptSessionId !== null) {
            $query->whereKeyNot($exceptSessionId);
        }

        if ($query->lockForUpdate()->first()) {
            throw ValidationException::withMessages([
                'table' => 'This table already has an open session.',
            ]);
        }
    }

    protected function assertSameBranch(TableSession $session, DiningTable $table): void
    {
        if ($session->branch_id !== $table->branch_id) {
            throw ValidationException::withMessages([
                'target_table_id' => 'The target table must be in the same branch.',
            ]);
        }
    }

    protected function assertTenantOwned(int $tenantId): void
    {
        if (! $this->context->hasTenant() || $this->context->tenantId() !== $tenantId) {
            throw ValidationException::withMessages([
                'table' => 'This record does not belong to the current tenant.',
            ]);
        }
    }

    protected function isOrderSettled(Order $order): bool
    {
        $status = $order->status instanceof OrderStatus ? $order->status->value : $order->status;
        $isTerminal = in_array($status, [OrderStatus::Served->value, OrderStatus::Completed->value], true);

        return $isTerminal && (float) $order->balance_due <= 0;
    }

    protected function occupyTable(DiningTable $table): void
    {
        $table->update(['status' => TableStatus::Occupied->value]);
    }

    protected function releaseTableIfIdle(?DiningTable $table): void
    {
        if (! $table) {
            return;
        }

        $hasOpenSession = TableSession::query()
            ->where('dining_table_id', $table->id)
            ->where('status', TableSessionStatus::Open->value)
            ->exists();

        if (! $hasOpenSession) {
            $table->update(['status' => TableStatus::Available->value]);
        }
    }

    protected function audit(
        string $event,
        TableSession $session,
        ?array $before = null,
        ?array $after = null,
    ): void {
        AuditLogger::log(
            event: $event,
            entityType: TableSession::class,
            entityId: (string) $session->id,
            before: $before,
            after: $after,
            description: "Table session {$session->session_number}: {$event}",
        );
    }
}
