<?php

namespace App\Notifications;

use App\Models\Settlement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SettlementStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Settlement $settlement,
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
            'settlement_id' => $this->settlement->id,
            'reference' => $this->settlement->reference,
            'settlement_type' => $this->settlement->settlement_type,
            'frequency' => $this->settlement->frequency,
            'status' => $this->settlement->status,
            'amount' => (float) $this->settlement->amount,
            'title' => $this->title,
            'message' => $this->message,
        ];
    }
}
