<?php

namespace App\Events;

use App\Models\DeliveryRequest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryOfferUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public DeliveryRequest $deliveryRequest,
        public string $previousStatus,
        public string $newStatus,
        public string $updatedAt
    ) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("delivery-partners.{$this->deliveryRequest->delivery_partner_id}"),
            new PrivateChannel("orders.{$this->deliveryRequest->order_id}"),
            new PrivateChannel('dispatch.admin'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'delivery.offer.updated';
    }

    /**
     * Minimal offer status update: never exposes customer address or phone.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'delivery_request_id' => $this->deliveryRequest->id,
            'order_id' => $this->deliveryRequest->order_id,
            'previous_status' => $this->previousStatus,
            'status' => $this->newStatus,
            'updated_at' => $this->updatedAt,
        ];
    }
}
