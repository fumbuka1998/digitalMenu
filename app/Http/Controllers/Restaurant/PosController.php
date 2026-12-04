<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Menu\PublicMenuBuilder;
use App\Support\Orders\OrderPlacementService;
use App\Support\Orders\OrderWorkflowService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(Request $request, TenantContext $context, PublicMenuBuilder $menuBuilder): View
    {
        $this->authorizePermission('orders.create');

        $tenant = $context->tenant();
        $branches = $this->accessibleBranches($context);

        $branch = $this->resolveBranch($request, $context, $branches);
        if ($branch) {
            $request->session()->put('pos_branch_id', $branch->id);
            try {
                $context->setBranch($branch);
            } catch (\RuntimeException) {
                // ignore if not assignable in edge cases
            }
        }

        $menu = $branch ? $menuBuilder->build($tenant, $branch) : ['categories' => collect()];
        $tables = $branch
            ? DiningTable::query()->with('activeSession')->where('branch_id', $branch->id)->where('is_active', true)->orderBy('sort_order')->orderBy('table_number')->get()
            : collect();

        $cart = $branch ? $this->getCart($request, $branch->id) : ['lines' => []];
        $cartSummary = $this->summarizeCart($tenant, $branch, $cart, $menuBuilder);

        return view('restaurant.pos.index', [
            'tenant' => $tenant,
            'branches' => $branches,
            'branch' => $branch,
            'categories' => $menu['categories'],
            'tables' => $tables,
            'cart' => $cartSummary,
            'approvers' => $this->discountApprovers($tenant),
            'canApplyDiscount' => $context->can('discounts.apply'),
            'canApproveDiscount' => $context->can('discounts.approve'),
        ]);
    }

    public function add(Request $request, TenantContext $context): RedirectResponse|JsonResponse
    {
        $this->authorizePermission('orders.create');
        $branch = $this->branchFromRequest($request, $context);

        $data = $request->validate([
            'menu_item_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'note' => ['nullable', 'string', 'max:500'],
            'modifiers' => ['nullable', 'array'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'in:fixed,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $cart = $this->getCart($request, $branch->id);
        $cart['lines'][] = [
            'line_id' => (string) Str::uuid(),
            'menu_item_id' => (int) $data['menu_item_id'],
            'quantity' => (int) ($data['quantity'] ?? 1),
            'note' => $data['note'] ?? null,
            'modifiers' => $this->normalizeModifiers($data['modifiers'] ?? []),
            'discount_total' => $data['discount_total'] ?? null,
            'discount_type' => $data['discount_type'] ?? null,
            'discount_value' => $data['discount_value'] ?? null,
        ];
        $this->putCart($request, $branch->id, $cart);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Item added to cart.');
    }

    protected function normalizeModifiers(array $modifiers): array
    {
        $out = [];

        foreach ($modifiers as $key => $val) {
            if (! is_array($val)) {
                continue;
            }

            // Flat: ['group_id' => .., 'option_id' => ..]
            if (array_key_exists('option_id', $val) || array_key_exists('group_id', $val)) {
                if (! empty($val['option_id'])) {
                    $out[] = [
                        'group_id' => (int) ($val['group_id'] ?? $key),
                        'option_id' => (int) $val['option_id'],
                    ];
                }

                continue;
            }

            // Nested: group_id => [selection/opt => ['group_id' => .., 'option_id' => ..]]
            foreach ($val as $sub) {
                if (! is_array($sub) || empty($sub['option_id'])) {
                    continue;
                }
                $out[] = [
                    'group_id' => (int) ($sub['group_id'] ?? $key),
                    'option_id' => (int) $sub['option_id'],
                ];
            }
        }

        return array_values($out);
    }

    public function update(Request $request, TenantContext $context): RedirectResponse|JsonResponse
    {
        $this->authorizePermission('orders.create');
        $branch = $this->branchFromRequest($request, $context);

        $data = $request->validate([
            'line_id' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
            'line_discount_total' => ['nullable', 'numeric', 'min:0'],
        ]);

        $cart = $this->getCart($request, $branch->id);
        $lines = [];
        foreach ($cart['lines'] as $line) {
            if ($line['line_id'] !== $data['line_id']) {
                $lines[] = $line;

                continue;
            }
            if ((int) $data['quantity'] > 0) {
                $line['quantity'] = (int) $data['quantity'];
                if (array_key_exists('line_discount_total', $data) && $data['line_discount_total'] !== null) {
                    $line['discount_total'] = $data['line_discount_total'];
                    $line['discount_type'] = null;
                    $line['discount_value'] = null;
                }
                $lines[] = $line;
            }
        }
        $cart['lines'] = array_values($lines);
        $this->putCart($request, $branch->id, $cart);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function remove(Request $request, TenantContext $context): RedirectResponse|JsonResponse
    {
        $this->authorizePermission('orders.create');
        $branch = $this->branchFromRequest($request, $context);

        $data = $request->validate(['line_id' => ['required', 'string']]);
        $cart = $this->getCart($request, $branch->id);
        $cart['lines'] = array_values(array_filter($cart['lines'], fn ($l) => $l['line_id'] !== $data['line_id']));
        $this->putCart($request, $branch->id, $cart);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function clear(Request $request, TenantContext $context): RedirectResponse|JsonResponse
    {
        $this->authorizePermission('orders.create');
        $branch = $this->branchFromRequest($request, $context);
        $this->putCart($request, $branch->id, ['lines' => []]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function checkout(Request $request, TenantContext $context, OrderPlacementService $service): RedirectResponse
    {
        $this->authorizePermission('orders.create');

        $tenant = $context->tenant();
        $branch = $this->branchFromRequest($request, $context);
        $cart = $this->getCart($request, $branch->id);

        $data = $request->validate([
            'order_type' => ['required', 'in:dine_in,takeaway,counter'],
            'dining_table_id' => ['nullable', 'integer'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'discount_type' => ['nullable', 'in:fixed,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:500'],
            'discount_approved_by_user_id' => ['nullable', 'integer', 'min:1'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'send_to_kitchen' => ['nullable', 'boolean'],
        ]);

        $discountType = $data['discount_type'] ?? null;
        $discountValue = $data['discount_value'] ?? null;
        if ($discountType && (! $discountValue || (float) $discountValue <= 0)) {
            return back()->withErrors(['discount_value' => 'Enter a discount amount greater than zero.'])->withInput();
        }

        if (! $discountType && $discountValue && (float) $discountValue > 0) {
            return back()->withErrors(['discount_type' => 'Select a discount type.'])->withInput();
        }

        $table = null;
        $tableSessionId = null;
        if (! empty($data['dining_table_id'])) {
            $table = DiningTable::query()
                ->where('branch_id', $branch->id)
                ->whereKey($data['dining_table_id'])
                ->first();
            $tableSessionId = $table?->activeSession?->id;
        }

        $payload = [
            'order_type' => $data['order_type'],
            'customer_name' => $data['customer_name'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'customer_note' => $data['customer_note'] ?? null,
            'table_session_id' => $tableSessionId,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount_reason' => $data['discount_reason'] ?? null,
            'discount_approved_by_user_id' => $data['discount_approved_by_user_id'] ?? null,
            'coupon_code' => $data['coupon_code'] ?? null,
            'idempotency_key' => 'pos-'.(string) Str::uuid(),
        ];

        try {
            $result = $service->place(
                $tenant,
                $branch,
                $table,
                $cart['lines'],
                $payload,
                null,
                $data['order_type'] === 'counter' ? 'counter' : 'pos',
                $request->user()?->id,
                OrderStatus::Pending,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $order = $result['order'];

        // Optionally auto-confirm and send to kitchen for faster POS flow.
        if (! empty($data['send_to_kitchen'])) {
            try {
                app(OrderWorkflowService::class)->transition($order, OrderStatus::Confirmed, $request->user(), 'staff');
                $order = $order->fresh();
                app(OrderWorkflowService::class)->transition($order, OrderStatus::Preparing, $request->user(), 'staff');
            } catch (\Throwable) {
                // leave at current valid state if transitions not permitted
            }
        }

        $this->putCart($request, $branch->id, ['lines' => []]);

        return redirect()
            ->route('orders.show', ['tenant' => $tenant->slug, 'order' => $order->public_id])
            ->with('status', "Order {$order->order_number} created.");
    }

    protected function accessibleBranches(TenantContext $context)
    {
        $membership = $context->membership();
        $query = Branch::query()->active()->orderBy('name');
        if (! $membership->hasAllBranchesScope()) {
            $ids = $membership->branches()->pluck('branches.id');
            $query->whereIn('id', $ids);
        }

        return $query->get();
    }

    protected function resolveBranch(Request $request, TenantContext $context, $branches): ?Branch
    {
        $requested = $request->integer('branch_id') ?: $request->session()->get('pos_branch_id');
        if ($requested) {
            $b = $branches->firstWhere('id', (int) $requested);
            if ($b) {
                return $b;
            }
        }

        if ($context->branchId()) {
            $b = $branches->firstWhere('id', $context->branchId());
            if ($b) {
                return $b;
            }
        }

        return $branches->first();
    }

    protected function branchFromRequest(Request $request, TenantContext $context): Branch
    {
        $branches = $this->accessibleBranches($context);
        $branchId = $request->integer('branch_id') ?: $request->session()->get('pos_branch_id');
        $branch = $branches->firstWhere('id', (int) $branchId) ?: $branches->first();
        abort_unless($branch, 422, 'No accessible branch for POS.');

        return $branch;
    }

    protected function cartKey(int $branchId): string
    {
        return "pos_cart_branch_{$branchId}";
    }

    protected function getCart(Request $request, int $branchId): array
    {
        return $request->session()->get($this->cartKey($branchId), ['lines' => []]);
    }

    protected function putCart(Request $request, int $branchId, array $cart): void
    {
        $request->session()->put($this->cartKey($branchId), $cart);
    }

    protected function summarizeCart(Tenant $tenant, ?Branch $branch, array $cart, PublicMenuBuilder $menuBuilder): array
    {
        if (! $branch || empty($cart['lines'])) {
            return ['lines' => [], 'subtotal' => '0.00'];
        }

        $lines = [];
        $subtotal = 0.0;

        foreach ($cart['lines'] as $line) {
            $item = $menuBuilder->findItem($tenant, $branch, (int) $line['menu_item_id']);
            if (! $item) {
                continue;
            }
            $override = $menuBuilder->availabilityFor($tenant, $branch, $item->id);
            $effective = $menuBuilder->effectiveItem($item, $override);
            $modifierTotal = 0.0;
            $modLabels = [];

            foreach (($line['modifiers'] ?? []) as $m) {
                try {
                    $resolved = $menuBuilder->resolveModifierSelection($tenant, $item, (int) $m['group_id'], (int) $m['option_id']);
                    $modifierTotal += (float) $resolved['option']->price_adjustment;
                    $modLabels[] = $resolved['option']->name;
                } catch (\Throwable) {
                }
            }

            $qty = max(1, (int) ($line['quantity'] ?? 1));
            $unit = (float) $effective['price'] + $modifierTotal;
            $lineTotal = $unit * $qty;
            $lineDiscount = $this->cartLineDiscount($line, $lineTotal);
            $subtotal += $lineTotal;

            $lines[] = [
                'line_id' => $line['line_id'],
                'name' => $item->name,
                'quantity' => $qty,
                'unit' => number_format($unit, 2, '.', ''),
                'discount_total' => number_format($lineDiscount, 2, '.', ''),
                'total' => number_format(max(0.0, $lineTotal - $lineDiscount), 2, '.', ''),
                'gross_total' => number_format($lineTotal, 2, '.', ''),
                'modifiers' => $modLabels,
                'note' => $line['note'] ?? null,
                'available' => $effective['available'],
            ];
        }

        return [
            'lines' => $lines,
            'subtotal' => number_format($subtotal, 2, '.', ''),
        ];
    }

    protected function cartLineDiscount(array $line, float $grossTotal): float
    {
        if (isset($line['discount_total']) && is_numeric($line['discount_total'])) {
            return round(min($grossTotal, max(0.0, (float) $line['discount_total'])), 2);
        }

        $type = $line['discount_type'] ?? null;
        $value = $line['discount_value'] ?? null;
        if (! is_numeric($value)) {
            return 0.0;
        }

        $discount = $type === 'percent'
            ? $grossTotal * min(100.0, max(0.0, (float) $value)) / 100
            : ($type === 'fixed' ? (float) $value : 0.0);

        return round(min($grossTotal, max(0.0, $discount)), 2);
    }

    /**
     * @return Collection<int, User>
     */
    protected function discountApprovers(Tenant $tenant): Collection
    {
        return TenantMembership::query()
            ->where('tenant_id', $tenant->id)
            ->active()
            ->with(['user:id,name', 'roles.permissions:id,name'])
            ->get()
            ->filter(fn (TenantMembership $membership): bool => $membership->roles
                ->flatMap(fn ($role) => $role->permissions)
                ->contains('name', 'discounts.approve'))
            ->map(fn (TenantMembership $membership) => $membership->user)
            ->filter()
            ->values();
    }
}
