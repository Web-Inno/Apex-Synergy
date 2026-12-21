<?php

namespace App\Events;

use App\Models\DeliveryRequest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryOfferCreated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public DeliveryRequest $deliveryRequest
    ) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("delivery-partners.{$this->deliveryRequest->delivery_partner_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'delivery.offer.created';
    }

    /**
     * Minimal offer payload: never exposes customer address or phone before assignment.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $order = $this->deliveryRequest->order;

        return [
            'delivery_request_id' => $this->deliveryRequest->id,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'restaurant_branch_id' => $order->restaurant_branch_id,
            'delivery_fee' => (float) $order->delivery_fee,
            'expires_at' => $this->deliveryRequest->expires_at?->toIso8601String(),
        ];
    }
}
