<?php

namespace App\Support\Shifts;

use App\Enums\CashierShiftStatus;
use App\Enums\CashMovementType;
use App\Enums\PaymentTransactionStatus;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Numbering\NumberSequenceService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashierShiftService
{
    public function __construct(
        protected NumberSequenceService $numbers,
    ) {}

    public function open(Tenant $tenant, Branch $branch, User $user, string|float|int $openingCash): CashierShift
    {
        return DB::transaction(function () use ($tenant, $branch, $user, $openingCash) {
            $existing = CashierShift::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('branch_id', $branch->id)
                ->where('user_id', $user->id)
                ->where('status', CashierShiftStatus::Open->value)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages(['shift' => 'You already have an open shift for this branch.']);
            }

            $period = now()->format('Ym');
            $prefix = 'SHF-'.$branch->id.'-'.now()->format('ymd');
            $shiftNumber = $this->numbers->next($tenant->id, $branch->id, 'shift', $period, $prefix);

            $shift = CashierShift::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'shift_number' => $shiftNumber,
                'status' => CashierShiftStatus::Open->value,
                'opening_cash' => $this->money((float) $openingCash),
                'expected_cash' => $this->money((float) $openingCash),
                'opened_at' => now(),
                'opened_by' => $user->id,
            ]);

            AuditLogger::log(
                event: 'shift.opened',
                entityType: CashierShift::class,
                entityId: (string) $shift->id,
                before: null,
                after: [
                    'opening_cash' => $shift->opening_cash,
                    'branch_id' => $branch->id,
                ],
                description: "Shift {$shift->shift_number} opened",
            );

            return $shift;
        });
    }

    public function close(CashierShift $shift, User $user, string|float|int $countedCash, ?string $note = null): CashierShift
    {
        return DB::transaction(function () use ($shift, $user, $countedCash, $note) {
            $locked = CashierShift::withoutGlobalScope(TenantScope::class)
                ->whereKey($shift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CashierShiftStatus::Open) {
                throw ValidationException::withMessages(['shift' => 'Only an open shift can be closed.']);
            }

            $expected = $this->calculateExpectedCash($locked);
            $counted = $this->money((float) $countedCash);
            $variance = $this->money((float) $counted - (float) $expected);

            $before = $locked->only(['status', 'expected_cash', 'counted_cash', 'variance', 'closed_at']);
            $locked->forceFill([
                'status' => CashierShiftStatus::Closed->value,
                'expected_cash' => $expected,
                'counted_cash' => $counted,
                'variance' => $variance,
                'closed_at' => now(),
                'closed_by' => $user->id,
                'closing_note' => $note ? trim($note) : null,
            ])->save();

            AuditLogger::log(
                event: 'shift.closed',
                entityType: CashierShift::class,
                entityId: (string) $locked->id,
                before: $before,
                after: $locked->only(['status', 'expected_cash', 'counted_cash', 'variance', 'closed_at']),
                description: "Shift {$locked->shift_number} closed",
            );

            return $locked->fresh();
        });
    }

    public function addMovement(CashierShift $shift, CashMovementType $type, string|float|int $amount, string $reason, User $user): CashMovement
    {
        return DB::transaction(function () use ($shift, $type, $amount, $reason, $user) {
            $locked = CashierShift::withoutGlobalScope(TenantScope::class)
                ->whereKey($shift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CashierShiftStatus::Open) {
                throw ValidationException::withMessages(['shift' => 'Cash movements can only be recorded on an open shift.']);
            }

            $amt = $this->money((float) $amount);
            if ((float) $amt <= 0) {
                throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
            }
            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => 'Reason is required.']);
            }

            $movement = CashMovement::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $locked->tenant_id,
                'branch_id' => $locked->branch_id,
                'cashier_shift_id' => $locked->id,
                'movement_type' => $type->value,
                'amount' => $amt,
                'reason' => $reason,
                'recorded_by_user_id' => $user->id,
                'created_at' => now(),
            ]);

            AuditLogger::log(
                event: 'shift.movement_recorded',
                entityType: CashMovement::class,
                entityId: (string) $movement->id,
                before: null,
                after: [
                    'shift_id' => $locked->id,
                    'type' => $type->value,
                    'amount' => $amt,
                ],
                description: "Cash movement recorded for shift {$locked->shift_number}",
            );

            return $movement;
        });
    }

    public function calculateExpectedCash(CashierShift $shift): string
    {
        $cashPayments = (float) $shift->payments()
            ->withoutGlobalScope(TenantScope::class)
            ->where('status', PaymentTransactionStatus::Succeeded->value)
            ->whereHas('paymentMethod', function ($q) {
                $q->where('code', 'cash');
            })
            ->sum('amount');

        $cashIn = (float) $shift->movements()
            ->withoutGlobalScope(TenantScope::class)
            ->where('movement_type', CashMovementType::CashIn->value)
            ->sum('amount');
        $cashOut = (float) $shift->movements()
            ->withoutGlobalScope(TenantScope::class)
            ->whereIn('movement_type', [CashMovementType::CashOut->value, CashMovementType::CashDrop->value])
            ->sum('amount');

        $expected = (float) $shift->opening_cash + $cashPayments + $cashIn - $cashOut;

        return $this->money($expected);
    }

    public function findOpenFor(User $user, ?int $branchId = null): ?CashierShift
    {
        $q = CashierShift::withoutGlobalScope(TenantScope::class)
            ->where('user_id', $user->id)
            ->where('status', CashierShiftStatus::Open->value);
        if ($branchId) {
            $q->where('branch_id', $branchId);
        }

        return $q->latest('opened_at')->first();
    }

    protected function money(float $value): string
    {
        return number_format(round($value, 2), 2, '.', '');
    }
}
