<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\AiSecurityEvent;
use App\Models\AiUsageLog;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\AiSecurityEscalationNotification;
use App\Notifications\SupportTicketCreatedNotification;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class AiEscalationService
{
    public function __construct(
        private readonly AiSecurityGuardService $guard,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Record a security or operational event and notify admins according to severity rules.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function recordSecurityEvent(
        ?Request $request,
        ?User $user,
        ?AiConversation $conversation,
        string $severity,
        string $category,
        string $actionTaken,
        string $rawSummary,
        ?int $orderId = null,
        array $metadata = [],
    ): AiSecurityEvent {
        $redactedSummary = Str::limit($this->guard->redactSensitiveText($rawSummary), 480);
        $redactedMetadata = $this->audit->redact($metadata);

        $event = AiSecurityEvent::create([
            'reference' => 'AISEC-'.strtoupper(Str::random(8)),
            'user_id' => $user?->id,
            'ai_conversation_id' => $conversation?->id,
            'order_id' => $orderId,
            'ip_address' => $request?->ip(),
            'severity' => $severity,
            'category' => $category,
            'action_taken' => $actionTaken,
            'redacted_summary' => $redactedSummary,
            'metadata' => $redactedMetadata,
            'review_status' => AiSecurityEvent::REVIEW_NEW,
        ]);

        // Record audit trail for MEDIUM+ events
        if ($request !== null && in_array($severity, [
            AiSecurityEvent::SEVERITY_MEDIUM,
            AiSecurityEvent::SEVERITY_HIGH,
            AiSecurityEvent::SEVERITY_CRITICAL,
        ], true)) {
            try {
                $this->audit->record(
                    $request,
                    "ai_security.{$category}",
                    'ai_assistant',
                    $event,
                    null,
                    [
                        'reference' => $event->reference,
                        'severity' => $severity,
                        'action_taken' => $actionTaken,
                    ]
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to write AI security audit log.', ['error' => $e->getMessage()]);
            }
        }

        // Primary channel: Admin database notifications for MEDIUM / HIGH / CRITICAL
        if (in_array($severity, [
            AiSecurityEvent::SEVERITY_MEDIUM,
            AiSecurityEvent::SEVERITY_HIGH,
            AiSecurityEvent::SEVERITY_CRITICAL,
        ], true)) {
            $this->notifyAdminsDatabase($event);
        }

        // Secondary channel: Configurable throttled email for HIGH / CRITICAL only
        if (in_array($severity, [
            AiSecurityEvent::SEVERITY_HIGH,
            AiSecurityEvent::SEVERITY_CRITICAL,
        ], true)) {
            $this->sendThrottledEscalationEmail($event);
        }

        return $event;
    }

    /**
     * Notify admins when a new customer support ticket is created through HuHu Support / AI.
     */
    public function notifySupportTicketCreated(SupportTicket $ticket): void
    {
        try {
            $admins = $this->adminRecipients();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new SupportTicketCreatedNotification($ticket, ['database']));
            }

            if ($ticket->priority === 'urgent') {
                $email = $this->configuredEscalationEmail();
                if ($email !== null) {
                    Notification::route('mail', $email)
                        ->notify(new SupportTicketCreatedNotification($ticket, ['mail']));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch support ticket admin notification.', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Check if sustained Groq provider failures cross threshold and alert admins (throttled).
     */
    public function checkProviderFailureThreshold(?Request $request, string $errorCode): void
    {
        $threshold = max(1, (int) config('ai.provider_failure_alert_threshold', 5));

        $recentFailures = AiUsageLog::query()
            ->where('created_at', '>=', now()->subMinutes(10))
            ->whereIn('status', ['provider_error', 'timeout'])
            ->count();

        if ($recentFailures < $threshold) {
            return;
        }

        $alreadyAlerted = AiSecurityEvent::query()
            ->where('category', 'provider_outage')
            ->where('created_at', '>=', now()->subMinutes(max(5, (int) config('ai.alert_email_throttle_minutes', 30))))
            ->exists();

        if ($alreadyAlerted) {
            return;
        }

        $this->recordSecurityEvent(
            $request,
            null,
            null,
            AiSecurityEvent::SEVERITY_HIGH,
            'provider_outage',
            'fallback_returned',
            "Groq AI provider experienced {$recentFailures} failures in the last 10 minutes (latest code: {$errorCode}).",
            null,
            ['recent_failures' => $recentFailures, 'error_code' => $errorCode]
        );
    }

    private function notifyAdminsDatabase(AiSecurityEvent $event): void
    {
        try {
            $admins = $this->adminRecipients();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new AiSecurityEscalationNotification($event, ['database']));
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to send Admin DB notification for AI security event.', [
                'event_id' => $event->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function sendThrottledEscalationEmail(AiSecurityEvent $event): void
    {
        $email = $this->configuredEscalationEmail();
        if ($email === null) {
            // Never silently send to an arbitrary or hardcoded email address.
            return;
        }

        $throttleMinutes = max(1, (int) config('ai.alert_email_throttle_minutes', 30));

        // Deduplicate/throttle repeated alerts for the same category & actor unless CRITICAL
        if ($event->severity !== AiSecurityEvent::SEVERITY_CRITICAL) {
            $recentlySent = AiSecurityEvent::query()
                ->whereKeyNot($event->id)
                ->where('category', $event->category)
                ->whereNotNull('email_sent_at')
                ->where('email_sent_at', '>=', now()->subMinutes($throttleMinutes))
                ->where(function ($query) use ($event) {
                    if ($event->user_id !== null) {
                        $query->where('user_id', $event->user_id);
                    } elseif ($event->ip_address !== null) {
                        $query->where('ip_address', $event->ip_address);
                    }
                })
                ->exists();

            if ($recentlySent) {
                return;
            }
        }

        try {
            Notification::route('mail', $email)
                ->notify(new AiSecurityEscalationNotification($event, ['mail']));

            $event->forceFill(['email_sent_at' => now()])->save();
        } catch (\Throwable $e) {
            // Mail failures must never break customer chat responses.
            Log::warning('Failed to send AI escalation alert email.', [
                'event_reference' => $event->reference,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function configuredEscalationEmail(): ?string
    {
        $email = trim((string) config('ai.escalation_email', ''));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $email;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private function adminRecipients()
    {
        return User::query()
            ->where('status', 'active')
            ->whereHas('role', fn ($q) => $q->where('slug', 'admin'))
            ->get();
    }
}
