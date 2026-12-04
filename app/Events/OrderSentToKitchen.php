<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderSentToKitchen implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order) {}

    public function broadcastAs(): string
    {
        return 'order.sent.to.kitchen';
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("tenant.{$this->order->tenant_id}.branch.{$this->order->branch_id}.kitchen"),
            new PrivateChannel("tenant.{$this->order->tenant_id}.branch.{$this->order->branch_id}.orders"),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'order_public_id' => $this->order->public_id,
            'status' => $this->order->status->value,
        ];
    }
}
