<?php

namespace App\Events;

use App\Models\Delivery;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryPartnerAssigned implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Delivery $delivery,
        public int $restaurantProfileId
    ) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("orders.{$this->delivery->order_id}"),
            new PrivateChannel("restaurants.{$this->restaurantProfileId}"),
            new PrivateChannel("delivery-partners.{$this->delivery->delivery_partner_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'delivery.partner.assigned';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'delivery_id' => $this->delivery->id,
            'order_id' => $this->delivery->order_id,
            'delivery_status' => $this->delivery->status,
            'tracking_token' => $this->delivery->tracking_token,
            'vehicle_type' => $this->delivery->deliveryPartner?->vehicle_type,
        ];
    }
}
