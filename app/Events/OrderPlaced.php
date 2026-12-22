<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderPlaced implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public int $restaurantProfileId
    ) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("restaurants.{$this->restaurantProfileId}"),
            new PrivateChannel("orders.{$this->order->id}"),
            new PrivateChannel('dispatch.admin'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.placed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'order_status' => $this->order->order_status,
            'restaurant_branch_id' => $this->order->restaurant_branch_id,
            'subtotal' => (float) $this->order->subtotal,
            'delivery_fee' => (float) $this->order->delivery_fee,
            'total_amount' => (float) $this->order->total_amount,
            'placed_at' => $this->order->placed_at?->toIso8601String(),
        ];
    }
}
