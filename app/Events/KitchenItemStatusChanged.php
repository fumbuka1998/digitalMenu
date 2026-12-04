<?php

namespace App\Events;

use App\Models\OrderItem;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KitchenItemStatusChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public OrderItem $item, public string $fromStatus, public string $toStatus) {}

    public function broadcastAs(): string
    {
        return 'kitchen.item.status.changed';
    }

    public function broadcastOn(): array
    {
        $order = $this->item->relationLoaded('order') ? $this->item->order : $this->item->order()->withoutGlobalScopes()->first();

        return [
            new PrivateChannel("tenant.{$order->tenant_id}.branch.{$order->branch_id}.kitchen"),
            new PrivateChannel("tenant.{$order->tenant_id}.branch.{$order->branch_id}.orders"),
        ];
    }

    public function broadcastWith(): array
    {
        $order = $this->item->relationLoaded('order') ? $this->item->order : $this->item->order()->withoutGlobalScopes()->first();

        return [
            'order_public_id' => $order?->public_id,
            'order_item_public_id' => $this->item->public_id,
            'from_status' => $this->fromStatus,
            'to_status' => $this->toStatus,
        ];
    }
}
