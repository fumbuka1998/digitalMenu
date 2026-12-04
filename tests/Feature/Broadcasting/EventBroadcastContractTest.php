<?php

namespace Tests\Feature\Broadcasting;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Events\KitchenItemReady;
use App\Events\KitchenItemStarted;
use App\Events\KitchenItemStatusChanged;
use App\Events\OrderCancelled;
use App\Events\OrderConfirmed;
use App\Events\OrderCreated;
use App\Events\OrderReady;
use App\Events\OrderSentToKitchen;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderItem;
use Closure;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventBroadcastContractTest extends TestCase
{
    /**
     * @return array<string, array{0: Closure(Order, OrderItem): object, 1: string, 2: array<string, mixed>}>
     */
    public static function broadcastEvents(): array
    {
        return [
            'order created' => [
                fn (Order $order, OrderItem $item): OrderCreated => new OrderCreated($order),
                'order.created',
                [
                    'order_public_id' => 'order-public-id',
                    'order_number' => 'ORD-100',
                    'status' => 'confirmed',
                    'branch_id' => 20,
                ],
            ],
            'order status changed' => [
                fn (Order $order, OrderItem $item): OrderStatusChanged => new OrderStatusChanged($order, 'confirmed', 'preparing'),
                'order.status.changed',
                [
                    'order_public_id' => 'order-public-id',
                    'order_number' => 'ORD-100',
                    'from_status' => 'confirmed',
                    'to_status' => 'preparing',
                    'branch_id' => 20,
                ],
            ],
            'kitchen item status changed' => [
                fn (Order $order, OrderItem $item): KitchenItemStatusChanged => new KitchenItemStatusChanged($item, 'new', 'preparing'),
                'kitchen.item.status.changed',
                [
                    'order_public_id' => 'order-public-id',
                    'order_item_public_id' => 'item-public-id',
                    'from_status' => 'new',
                    'to_status' => 'preparing',
                ],
            ],
            'kitchen item started' => [
                fn (Order $order, OrderItem $item): KitchenItemStarted => new KitchenItemStarted($item),
                'kitchen.item.started',
                [
                    'order_public_id' => 'order-public-id',
                    'order_item_public_id' => 'item-public-id',
                    'kitchen_status' => 'preparing',
                ],
            ],
            'kitchen item ready' => [
                fn (Order $order, OrderItem $item): KitchenItemReady => new KitchenItemReady($item),
                'kitchen.item.ready',
                [
                    'order_public_id' => 'order-public-id',
                    'order_item_public_id' => 'item-public-id',
                    'kitchen_status' => 'preparing',
                ],
            ],
            'order confirmed' => [
                fn (Order $order, OrderItem $item): OrderConfirmed => new OrderConfirmed($order),
                'order.confirmed',
                [
                    'order_public_id' => 'order-public-id',
                    'status' => 'confirmed',
                ],
            ],
            'order sent to kitchen' => [
                fn (Order $order, OrderItem $item): OrderSentToKitchen => new OrderSentToKitchen($order),
                'order.sent.to.kitchen',
                [
                    'order_public_id' => 'order-public-id',
                    'status' => 'confirmed',
                ],
            ],
            'order ready' => [
                fn (Order $order, OrderItem $item): OrderReady => new OrderReady($order),
                'order.ready',
                [
                    'order_public_id' => 'order-public-id',
                    'status' => 'confirmed',
                ],
            ],
            'order cancelled' => [
                fn (Order $order, OrderItem $item): OrderCancelled => new OrderCancelled($order),
                'order.cancelled',
                [
                    'order_public_id' => 'order-public-id',
                    'status' => 'confirmed',
                ],
            ],
        ];
    }

    /**
     * @param  Closure(Order, OrderItem): object  $eventFactory
     * @param  array<string, mixed>  $expectedPayload
     */
    #[DataProvider('broadcastEvents')]
    public function test_events_broadcast_stable_names_channels_and_payloads(Closure $eventFactory, string $expectedName, array $expectedPayload): void
    {
        $order = Order::factory()->make([
            'tenant_id' => 10,
            'branch_id' => 20,
            'public_id' => 'order-public-id',
            'order_number' => 'ORD-100',
            'status' => OrderStatus::Confirmed,
        ]);
        $item = new OrderItem([
            'tenant_id' => 10,
            'order_id' => 1,
            'public_id' => 'item-public-id',
            'kitchen_status' => KitchenStatus::Preparing,
        ]);
        $item->setRelation('order', $order);

        $event = $eventFactory($order, $item);

        $this->assertInstanceOf(ShouldBroadcastNow::class, $event);
        $this->assertInstanceOf(ShouldRescue::class, $event);
        $this->assertInstanceOf(ShouldDispatchAfterCommit::class, $event);
        $this->assertSame($expectedName, $event->broadcastAs());
        $this->assertSame([
            'private-tenant.10.branch.20.kitchen',
            'private-tenant.10.branch.20.orders',
        ], array_map(static fn ($channel): string => $channel->name, $event->broadcastOn()));
        $this->assertSame($expectedPayload, $event->broadcastWith());
    }
}
