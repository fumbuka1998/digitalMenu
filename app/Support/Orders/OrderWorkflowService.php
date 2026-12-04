<?php

namespace App\Support\Orders;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Events\OrderCancelled;
use App\Events\OrderConfirmed;
use App\Events\OrderReady;
use App\Events\OrderSentToKitchen;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    /**
     * Allowed forward transitions.
     *
     * @var array<string, list<string>>
     */
    protected array $transitions = [
        OrderStatus::Draft->value => [OrderStatus::Pending->value, OrderStatus::Cancelled->value],
        OrderStatus::Pending->value => [OrderStatus::Confirmed->value, OrderStatus::Rejected->value, OrderStatus::Cancelled->value],
        OrderStatus::Confirmed->value => [OrderStatus::Preparing->value, OrderStatus::Cancelled->value],
        OrderStatus::Preparing->value => [OrderStatus::Ready->value, OrderStatus::Cancelled->value],
        OrderStatus::Ready->value => [OrderStatus::Served->value, OrderStatus::Cancelled->value],
        OrderStatus::Served->value => [OrderStatus::Completed->value],
        OrderStatus::Completed->value => [],
        OrderStatus::Cancelled->value => [],
        OrderStatus::Rejected->value => [],
    ];

    /**
     * Permission(s) required per target status. Any listed permission is sufficient.
     *
     * @var array<string, string|list<string>|null>
     */
    protected array $targetPermissions = [
        OrderStatus::Pending->value => 'orders.create',
        OrderStatus::Confirmed->value => 'orders.update',
        OrderStatus::Preparing->value => ['orders.send_to_kitchen', 'orders.update'],
        OrderStatus::Ready->value => 'orders.update',
        OrderStatus::Served->value => 'orders.update',
        OrderStatus::Completed->value => 'orders.complete',
        OrderStatus::Cancelled->value => 'orders.cancel',
        OrderStatus::Rejected->value => 'orders.update',
    ];

    public function canTransition(Order $order, OrderStatus $to): bool
    {
        $from = $order->status->value;

        return in_array($to->value, $this->transitions[$from] ?? [], true);
    }

    public function transition(Order $order, OrderStatus $to, ?User $actor, string $source = 'user', ?string $reason = null): Order
    {
        $from = $order->status;

        if (! $this->canTransition($order, $to)) {
            throw ValidationException::withMessages([
                'status' => "Cannot transition order from {$from->value} to {$to->value}.",
            ]);
        }

        $this->authorizeTransition($to, $actor);

        $order = DB::transaction(function () use ($order, $from, $to, $actor, $source, $reason) {
            $before = ['status' => $from->value];
            $updates = ['status' => $to->value];

            if ($to === OrderStatus::Confirmed) {
                $updates['confirmed_at'] = now();
            }
            if ($to === OrderStatus::Completed) {
                $updates['completed_at'] = now();
            }
            if (in_array($to, [OrderStatus::Cancelled, OrderStatus::Rejected], true)) {
                $updates['cancelled_at'] = now();
                $updates['cancellation_reason'] = $reason;
            }

            Order::withoutGlobalScope(TenantScope::class)
                ->whereKey($order->id)
                ->update($updates);

            // Keep item kitchen statuses roughly in sync with major order milestones.
            $this->syncKitchenStatuses($order, $to);

            OrderStatusHistory::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $order->tenant_id,
                'branch_id' => $order->branch_id,
                'order_id' => $order->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'changed_by_user_id' => $actor?->id,
                'change_source' => $source,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            $order = $order->fresh(['items.modifiers', 'diningTable', 'statusHistories']);

            AuditLogger::log(
                event: 'order.status_changed',
                entityType: Order::class,
                entityId: (string) $order->id,
                before: $before,
                after: ['status' => $to->value],
                description: "Order {$order->order_number} {$from->value} → {$to->value}",
            );

            $this->dispatchEvents($order, $from, $to);

            return $order;
        });

        return $order;
    }

    protected function authorizeTransition(OrderStatus $to, ?User $actor): void
    {
        $required = $this->targetPermissions[$to->value] ?? 'orders.update';
        $context = app(TenantContext::class);

        if (! $actor || ! $context->hasTenant() || $required === null) {
            return;
        }

        $perms = is_array($required) ? $required : [$required];
        foreach ($perms as $perm) {
            if ($context->can($perm)) {
                return;
            }
        }

        abort(403, 'Missing permission: '.implode(' or ', $perms));
    }

    protected function syncKitchenStatuses(Order $order, OrderStatus $to): void
    {
        $target = match ($to) {
            OrderStatus::Preparing => KitchenStatus::Preparing,
            OrderStatus::Ready => KitchenStatus::Ready,
            OrderStatus::Served => KitchenStatus::Served,
            OrderStatus::Cancelled, OrderStatus::Rejected => KitchenStatus::Cancelled,
            default => null,
        };

        if (! $target) {
            return;
        }

        $query = OrderItem::withoutGlobalScope(TenantScope::class)->where('order_id', $order->id);

        // Don't regress items that are already further along when marking preparing.
        if ($target === KitchenStatus::Preparing) {
            $query->where('kitchen_status', KitchenStatus::New->value);
        }
        if ($target === KitchenStatus::Ready) {
            $query->whereIn('kitchen_status', [KitchenStatus::New->value, KitchenStatus::Preparing->value]);
        }

        $query->update(['kitchen_status' => $target->value]);
    }

    protected function dispatchEvents(Order $order, OrderStatus $from, OrderStatus $to): void
    {
        event(new OrderStatusChanged($order, $from->value, $to->value));

        match ($to) {
            OrderStatus::Confirmed => event(new OrderConfirmed($order)),
            OrderStatus::Preparing => event(new OrderSentToKitchen($order)),
            OrderStatus::Ready => event(new OrderReady($order)),
            OrderStatus::Cancelled, OrderStatus::Rejected => event(new OrderCancelled($order)),
            default => null,
        };
    }
}
