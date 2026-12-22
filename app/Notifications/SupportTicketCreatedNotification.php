<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;

class SupportTicketCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $channels
     */
    public function __construct(
        public SupportTicket $ticket,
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
        $url = Route::has('admin.support-tickets.index')
            ? route('admin.support-tickets.index')
            : url('/admin/support-tickets');

        $mail = (new MailMessage)
            ->subject("HuHu Support Ticket #{$this->ticket->id} (".strtoupper($this->ticket->priority).')')
            ->line("Ticket #{$this->ticket->id} was submitted via HuHu Support.")
            ->line("Subject: {$this->ticket->subject}")
            ->line('Priority: '.strtoupper($this->ticket->priority))
            ->line("Customer Reference: User #{$this->ticket->user_id}");

        if ($this->ticket->order_id) {
            $mail->line("Linked Order Reference: Order #{$this->ticket->order_id}");
        }

        return $mail->action('Open Support Queue', $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'support_ticket_created',
            'support_ticket_id' => $this->ticket->id,
            'order_id' => $this->ticket->order_id,
            'user_id' => $this->ticket->user_id,
            'priority' => $this->ticket->priority,
            'title' => "New Support Ticket #{$this->ticket->id}",
            'message' => $this->ticket->subject,
        ];
    }
}
