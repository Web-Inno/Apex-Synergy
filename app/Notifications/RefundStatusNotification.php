<?php

namespace App\Notifications;

use App\Models\Refund;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RefundStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Refund $refund,
        public string $title,
        public string $message
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'refund_id' => $this->refund->id,
            'payment_id' => $this->refund->payment_id,
            'status' => $this->refund->status,
            'amount' => (float) $this->refund->amount,
            'title' => $this->title,
            'message' => $this->message,
        ];
    }
}
