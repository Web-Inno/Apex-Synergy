<?php

namespace App\Notifications;

use App\Models\GrowthProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GrowthProposalNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly GrowthProposal $proposal,
        public readonly string $subjectLine,
        public readonly string $bodyText,
        public readonly ?string $actionUrl = null
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return method_exists($notifiable, 'getKey') && $notifiable->getKey() !== null
            ? ['database', 'mail']
            : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subjectLine)
            ->line($this->bodyText)
            ->line("Reference: {$this->proposal->reference_number}");

        if ($this->actionUrl !== null) {
            $mail->action('Track Proposal', $this->actionUrl);
        }

        return $mail;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'proposal_id' => $this->proposal->id,
            'reference_number' => $this->proposal->reference_number,
            'status' => $this->proposal->status,
            'title' => $this->subjectLine,
            'message' => $this->bodyText,
        ];
    }
}
