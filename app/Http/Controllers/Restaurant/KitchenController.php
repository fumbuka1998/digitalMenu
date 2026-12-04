<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\KitchenStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\OrderItem;
use App\Models\Tenant;
use App\Support\Kitchen\KitchenBoardService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KitchenController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(Request $request, TenantContext $context, KitchenBoardService $board): View
    {
        $this->authorizePermission('orders.view');

        $branches = $this->accessibleBranches($context);
        $branch = $this->resolveBranch($request, $context, $branches);
        $orders = $branch ? $board->board($branch->id) : collect();

        return view('restaurant.kitchen.index', [
            'tenant' => $context->tenant(),
            'branches' => $branches,
            'branch' => $branch,
            'orders' => $orders,
        ]);
    }

    public function data(Request $request, TenantContext $context, KitchenBoardService $board): JsonResponse
    {
        $this->authorizePermission('orders.view');

        $branches = $this->accessibleBranches($context);
        $branch = $this->resolveBranch($request, $context, $branches);
        $orders = $branch ? $board->board($branch->id) : collect();

        $payload = $orders->map(function ($order) {
            return [
                'public_id' => $order->public_id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'order_type' => $order->order_type,
                'source' => $order->source,
                'customer_name' => $order->customer_name,
                'table' => $order->diningTable?->table_number,
                'placed_at' => $order->created_at?->toIso8601String(),
                'placed_human' => $order->created_at?->format('H:i'),
                'items' => $order->items->map(function ($item) {
                    return [
                        'public_id' => $item->public_id,
                        'name' => $item->item_name,
                        'quantity' => (float) $item->quantity,
                        'kitchen_status' => $item->kitchen_status instanceof KitchenStatus ? $item->kitchen_status->value : (string) $item->kitchen_status,
                        'note' => $item->special_instructions,
                        'modifiers' => $item->modifiers->map(fn ($m) => $m->group_name.': '.$m->option_name)->values()->all(),
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'orders' => $payload,
        ]);
    }

    public function updateItem(Request $request, Tenant $tenant, string $item, TenantContext $context, KitchenBoardService $board): RedirectResponse|JsonResponse
    {
        $this->authorizePermission('orders.update');

        $data = $request->validate([
            'kitchen_status' => ['required', 'string', 'in:preparing,ready,served,cancelled'],
        ]);

        $orderItem = OrderItem::withoutGlobalScope(TenantScope::class)
            ->where('public_id', $item)
            ->where('tenant_id', $context->tenantId())
            ->with('order')
            ->firstOrFail();

        try {
            $board->updateItemStatus($orderItem, KitchenStatus::from($data['kitchen_status']), $request->user());
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['errors' => $e->errors()], 422);
            }

            return back()->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Item status updated.');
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
        $requested = $request->integer('branch_id') ?: $request->session()->get('kitchen_branch_id');
        if ($requested) {
            $b = $branches->firstWhere('id', (int) $requested);
            if ($b) {
                $request->session()->put('kitchen_branch_id', $b->id);

                return $b;
            }
        }

        if ($context->branchId()) {
            $b = $branches->firstWhere('id', $context->branchId());
            if ($b) {
                $request->session()->put('kitchen_branch_id', $b->id);

                return $b;
            }
        }

        $first = $branches->first();
        if ($first) {
            $request->session()->put('kitchen_branch_id', $first->id);
        }

        return $first;
    }
}
