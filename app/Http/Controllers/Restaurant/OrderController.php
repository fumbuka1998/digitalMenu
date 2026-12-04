<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Tenant;
use App\Support\Orders\OrderWorkflowService;
use App\Support\Receipts\ReceiptService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(Request $request, TenantContext $context): View
    {
        $this->authorizePermission('orders.view');

        $status = $request->string('status')->toString();
        $query = Order::query()
            ->with(['diningTable', 'branch'])
            ->latest();

        if ($status !== '' && in_array($status, array_column(OrderStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(30)->withQueryString();

        $counts = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('restaurant.orders.index', [
            'tenant' => $context->tenant(),
            'orders' => $orders,
            'counts' => $counts,
            'currentStatus' => $status,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(Tenant $tenant, Order $order, TenantContext $context, OrderWorkflowService $workflow, ReceiptService $receipts): View
    {
        $this->authorizePermission('orders.view');

        $payments = Payment::withoutGlobalScope(TenantScope::class)
            ->where('order_id', $order->id)
            ->with(['paymentMethod', 'receivedBy'])
            ->latest()
            ->get();

        $refundTotals = Payment::withoutGlobalScope(TenantScope::class)
            ->where('payments.order_id', $order->id)
            ->join('refunds', 'refunds.payment_id', '=', 'payments.id')
            ->where('refunds.status', RefundStatus::Succeeded->value)
            ->selectRaw('payments.id as payment_id, SUM(refunds.amount) as refunded')
            ->groupBy('payments.id')
            ->pluck('refunded', 'payment_id');

        $order->load(['items.modifiers', 'diningTable', 'statusHistories']);

        $transitions = collect(OrderStatus::cases())
            ->filter(fn (OrderStatus $s) => $workflow->canTransition($order, $s))
            ->values();

        $paymentMethods = PaymentMethod::query()
            ->active()
            ->where(function ($q) use ($tenant) {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $tenant->id);
            })
            ->orderBy('sort_order')
            ->get();

        $receipt = $receipts->forOrder($order);

        return view('restaurant.orders.show', [
            'tenant' => $context->tenant(),
            'order' => $order->fresh(),
            'transitions' => $transitions,
            'payments' => $payments,
            'refundTotals' => $refundTotals,
            'paymentMethods' => $paymentMethods,
            'receipt' => $receipt,
        ]);
    }

    public function transition(Request $request, Tenant $tenant, Order $order, TenantContext $context, OrderWorkflowService $workflow): RedirectResponse
    {
        $this->authorizePermission('orders.update');

        $validated = $request->validate([
            'to_status' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $to = OrderStatus::tryFrom($validated['to_status']);
        if (! $to) {
            throw ValidationException::withMessages(['to_status' => 'Invalid status.']);
        }

        $workflow->transition(
            $order,
            $to,
            $request->user(),
            'user',
            $validated['reason'] ?? null,
        );

        return redirect()
            ->route('orders.show', ['tenant' => $context->tenant()->slug, 'order' => $order->public_id])
            ->with('status', "Order moved to {$to->value}.");
    }
}
