<?php

namespace App\Notifications;

use App\Models\AiSecurityEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;

class AiSecurityEscalationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $channels
     */
    public function __construct(
        public AiSecurityEvent $event,
        public array $channels = ['database'],
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $severityUpper = strtoupper($this->event->severity);
        $dashboardUrl = Route::has('admin.ai-alerts.index')
            ? route('admin.ai-alerts.index')
            : url('/admin/ai-alerts');

        $mail = (new MailMessage)
            ->subject("HuHu AI Security Alert — {$severityUpper} — {$this->event->reference}")
            ->line("Event Reference: {$this->event->reference}")
            ->line("Severity: {$severityUpper}")
            ->line('Category: '.str_replace('_', ' ', $this->event->category))
            ->line('Timestamp: '.($this->event->created_at?->toIso8601String() ?? now()->toIso8601String()))
            ->line('Actor Reference: '.($this->event->user_id ? "User #{$this->event->user_id}" : 'Guest Session'));

        if ($this->event->order_id) {
            $mail->line("Order Reference: Order #{$this->event->order_id}");
        }

        return $mail
            ->line("Redacted Summary: {$this->event->redacted_summary}")
            ->line("Action Taken: {$this->event->action_taken}")
            ->action('Review in HuHu Admin Security Queue', $dashboardUrl)
            ->line('For data minimization, raw credentials, OTPs, and sensitive payloads are never included in alert emails.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'ai_security_event',
            'event_id' => $this->event->id,
            'reference' => $this->event->reference,
            'severity' => $this->event->severity,
            'category' => $this->event->category,
            'user_id' => $this->event->user_id,
            'order_id' => $this->event->order_id,
            'action_taken' => $this->event->action_taken,
            'title' => 'AI Security Alert ('.strtoupper($this->event->severity).'): '.$this->event->reference,
            'message' => $this->event->redacted_summary,
        ];
    }
}
