<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\CashMovementType;
use App\Enums\PaymentTransactionStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\Shifts\CashierShiftService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashierShiftController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(Request $request, TenantContext $context, CashierShiftService $shifts): View
    {
        $this->authorizePermission('shifts.open');

        $user = $request->user();
        $branchId = $request->integer('branch_id') ?: null;
        $branches = Branch::query()->active()->orderBy('name')->get();

        $openShift = $shifts->findOpenFor($user, $branchId);
        $history = CashierShift::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $context->tenantId())
            ->where('user_id', $user->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->with('branch')
            ->latest('opened_at')
            ->limit(20)
            ->get();

        $summary = null;
        if ($openShift) {
            $openShift->load('branch');
            $summary = $this->shiftSummary($openShift);
        }

        return view('restaurant.shifts.index', [
            'tenant' => $context->tenant(),
            'branches' => $branches,
            'branchId' => $branchId,
            'openShift' => $openShift,
            'summary' => $summary,
            'history' => $history,
        ]);
    }

    public function open(Request $request, Tenant $tenant, TenantContext $context, CashierShiftService $shifts): RedirectResponse
    {
        $this->authorizePermission('shifts.open');

        $data = $request->validate([
            'branch_id' => ['required', 'integer'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $branch = Branch::withoutGlobalScope(TenantScope::class)
            ->where('id', $data['branch_id'])
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->firstOrFail();

        $shifts->open($tenant, $branch, $request->user(), $data['opening_cash']);

        return redirect()
            ->route('shifts.index', ['tenant' => $context->tenant()->slug, 'branch_id' => $branch->id])
            ->with('status', 'Shift opened.');
    }

    public function close(Request $request, Tenant $tenant, CashierShift $shift, TenantContext $context, CashierShiftService $shifts): RedirectResponse
    {
        $this->authorizePermission('shifts.close');

        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0'],
            'closing_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($shift->user_id !== $request->user()->id && ! $request->user()->can('settings.manage')) {
            abort(403);
        }

        $shifts->close($shift, $request->user(), $data['counted_cash'], $data['closing_note'] ?? null);

        return redirect()
            ->route('shifts.index', ['tenant' => $context->tenant()->slug, 'branch_id' => $shift->branch_id])
            ->with('status', 'Shift closed.');
    }

    public function movement(Request $request, Tenant $tenant, CashierShift $shift, TenantContext $context, CashierShiftService $shifts): RedirectResponse
    {
        $this->authorizePermission('shifts.open');

        $data = $request->validate([
            'movement_type' => ['required', 'in:cash_in,cash_out,cash_drop'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ($shift->user_id !== $request->user()->id) {
            abort(403);
        }

        $shifts->addMovement($shift, CashMovementType::from($data['movement_type']), $data['amount'], $data['reason'], $request->user());

        return redirect()
            ->route('shifts.index', ['tenant' => $context->tenant()->slug, 'branch_id' => $shift->branch_id])
            ->with('status', 'Cash movement recorded.');
    }

    protected function shiftSummary(CashierShift $shift): array
    {
        $payments = Payment::withoutGlobalScope(TenantScope::class)
            ->where('cashier_shift_id', $shift->id)
            ->where('status', PaymentTransactionStatus::Succeeded->value)
            ->with('paymentMethod')
            ->get();

        $byMethod = $payments->groupBy(fn ($p) => $p->paymentMethod?->name ?? ($p->provider ?? 'Other'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        $cashSales = (float) $payments->filter(fn ($p) => ($p->paymentMethod?->code ?? '') === 'cash')->sum('amount');
        $nonCashSales = (float) $payments->filter(fn ($p) => ($p->paymentMethod?->code ?? '') !== 'cash')->sum('amount');

        $cashIn = (float) $shift->movements()->withoutGlobalScope(TenantScope::class)->where('movement_type', 'cash_in')->sum('amount');
        $cashOut = (float) $shift->movements()->withoutGlobalScope(TenantScope::class)->whereIn('movement_type', ['cash_out', 'cash_drop'])->sum('amount');
        $expected = (float) $shift->opening_cash + $cashSales + $cashIn - $cashOut;

        return [
            'by_method' => $byMethod,
            'cash_sales' => $cashSales,
            'non_cash_sales' => $nonCashSales,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'expected_cash' => $expected,
        ];
    }
}
