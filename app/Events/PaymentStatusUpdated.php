<?php

namespace App\Events;

use App\Models\Payment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentStatusUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Payment $payment,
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
            new PrivateChannel("orders.{$this->payment->order_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'payment.status.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->payment->order_id,
            'payment_id' => $this->payment->id,
            'previous_status' => $this->previousStatus,
            'payment_status' => $this->newStatus,
            'payment_method' => $this->payment->payment_method,
            'updated_at' => $this->updatedAt,
        ];
    }
}
