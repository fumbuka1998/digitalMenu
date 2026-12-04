<?php

namespace App\Support\Kitchen;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Events\KitchenItemReady;
use App\Events\KitchenItemStarted;
use App\Events\KitchenItemStatusChanged;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Orders\OrderWorkflowService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KitchenBoardService
{
    /**
     * Orders relevant to the kitchen for a branch (source of truth for reconnect/fallback).
     */
    public function board(?int $branchId = null)
    {
        $query = Order::query()
            ->with(['items.modifiers', 'diningTable', 'branch'])
            ->whereIn('status', [
                OrderStatus::Confirmed->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ])
            ->oldest();

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get();
    }

    public function updateItemStatus(OrderItem $item, KitchenStatus $to, ?User $actor = null): OrderItem
    {
        $from = $item->kitchen_status instanceof KitchenStatus ? $item->kitchen_status : KitchenStatus::from((string) $item->kitchen_status);

        $allowed = match ($from) {
            KitchenStatus::New => [KitchenStatus::Preparing, KitchenStatus::Cancelled],
            KitchenStatus::Preparing => [KitchenStatus::Ready, KitchenStatus::Cancelled],
            KitchenStatus::Ready => [KitchenStatus::Served],
            KitchenStatus::Served, KitchenStatus::Cancelled => [],
        };

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'kitchen_status' => "Cannot move kitchen item from {$from->value} to {$to->value}.",
            ]);
        }

        return DB::transaction(function () use ($item, $from, $to, $actor) {
            OrderItem::withoutGlobalScope(TenantScope::class)
                ->whereKey($item->id)
                ->update(['kitchen_status' => $to->value]);

            $item = $item->fresh(['order']);

            event(new KitchenItemStatusChanged($item, $from->value, $to->value));

            if ($to === KitchenStatus::Preparing) {
                event(new KitchenItemStarted($item));
            }
            if ($to === KitchenStatus::Ready) {
                event(new KitchenItemReady($item));
            }

            // Auto-progress order: first item started => preparing; all items ready/served => ready.
            $order = $item->order()->withoutGlobalScope(TenantScope::class)->first();
            if ($order) {
                $this->syncOrderFromItems($order, $actor);
            }

            return $item->fresh();
        });
    }

    protected function syncOrderFromItems(Order $order, ?User $actor): void
    {
        $order = $order->fresh();
        $items = OrderItem::withoutGlobalScope(TenantScope::class)->where('order_id', $order->id)->get();
        if ($items->isEmpty()) {
            return;
        }

        $statuses = $items->map(fn ($i) => $i->kitchen_status instanceof KitchenStatus ? $i->kitchen_status->value : (string) $i->kitchen_status);
        $workflow = app(OrderWorkflowService::class);

        $anyStarted = $statuses->contains(fn ($s) => in_array($s, [KitchenStatus::Preparing->value, KitchenStatus::Ready->value, KitchenStatus::Served->value], true));
        $allDone = $statuses->every(fn ($s) => in_array($s, [KitchenStatus::Ready->value, KitchenStatus::Served->value, KitchenStatus::Cancelled->value], true));

        if ($anyStarted && $order->status === OrderStatus::Confirmed) {
            try {
                $workflow->transition($order, OrderStatus::Preparing, $actor, 'kitchen');
                $order = $order->fresh();
            } catch (\Throwable) {
            }
        }

        if ($allDone && $order->status === OrderStatus::Preparing) {
            try {
                $workflow->transition($order, OrderStatus::Ready, $actor, 'kitchen');
            } catch (\Throwable) {
            }
        }
    }
}
