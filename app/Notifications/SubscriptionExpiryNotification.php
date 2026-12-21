<?php

namespace App\Notifications;

use App\Models\RestaurantSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiryNotification extends Notification
{
    use Queueable;

    public function __construct(
        public RestaurantSubscription $subscription,
        public string $milestone,
        public string $title,
        public string $message
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->line($this->message)
            ->line('Subscription Plan: '.($this->subscription->plan?->name ?? 'Plan'))
            ->line('Please renew your subscription in the Restaurant Dashboard to keep your marketplace visibility active.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'subscription_id' => $this->subscription->id,
            'plan_name' => $this->subscription->plan?->name,
            'milestone' => $this->milestone,
            'title' => $this->title,
            'message' => $this->message,
        ];
    }
}
