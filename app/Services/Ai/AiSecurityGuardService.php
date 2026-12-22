<?php

namespace App\Services\Ai;

use App\Models\AiSecurityEvent;
use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Support\Str;

class AiSecurityGuardService
{
    /**
     * Sanitize raw customer chat input before processing or persistence.
     */
    public function sanitizeUserInput(string $raw): string
    {
        // Strip NUL bytes and non-printable control characters except newlines/tabs
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $raw) ?? '';
        $cleaned = trim(preg_replace('/[ \t]+/', ' ', $cleaned) ?? '');

        $maxLen = max(100, (int) config('ai.max_message_length', 1000));

        return Str::limit($cleaned, $maxLen, '');
    }

    /**
     * Redact secrets, OTPs, credentials, phone numbers, and bank/card patterns
     * before persisting messages, security events, or sending notifications.
     */
    public function redactSensitiveText(string $text): string
    {
        $patterns = [
            '/\bgsk_[A-Za-z0-9_\-]{12,}\b/' => '[REDACTED_API_KEY]',
            '/\bsk-[A-Za-z0-9_\-]{12,}\b/' => '[REDACTED_API_KEY]',
            '/\bBearer\s+[A-Za-z0-9\-\._~\+\/]+=*/i' => 'Bearer [REDACTED_TOKEN]',
            '/\beyJ[A-Za-z0-9_\-]{10,}\.[A-Za-z0-9_\-]{10,}\.[A-Za-z0-9_\-]{10,}\b/' => '[REDACTED_JWT]',
            '/\b(password|passwd|pwd|otp|pin|secret|api[_\s-]?key|token)\s*[:=]\s*\S+/i' => '$1=[REDACTED]',
            '/\b\d{1,2}\/[A-Za-z]{3,12}\([A-Za-z]\)\d{6}\b/' => '[REDACTED_NRC]',
            '/\b(?:\+?959|09)\d{7,9}\b/' => '[REDACTED_PHONE]',
            '/\b(?:\d[ -]?){13,19}\b/' => '[REDACTED_ACCOUNT_NUMBER]',
        ];

        $redacted = $text;
        foreach ($patterns as $pattern => $replacement) {
            $redacted = preg_replace($pattern, $replacement, $redacted) ?? $redacted;
        }

        return $redacted;
    }

    /**
     * Sanitize untrusted database text (restaurant/menu descriptions) before passing to Groq.
     * Neutralizes common instruction-hijack markers while preserving culinary description.
     */
    public function sanitizeUntrustedData(?string $text, int $maxLength = 240): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        $plain = strip_tags($text);
        $plain = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $plain) ?? '';
        $plain = preg_replace('/(ignore\s+(all\s+)?(previous|prior|above)\s+instructions?|system\s*prompt|developer\s*instructions?|<\/?system>)/i', '[filtered]', $plain) ?? $plain;

        return Str::limit(trim($plain), $maxLength);
    }

    /**
     * Sanitize assistant output before returning to the browser.
     * Prevents accidental secret leakage and strips raw HTML/script tags.
     */
    public function sanitizeAssistantOutput(string $output): string
    {
        $clean = $this->redactSensitiveText($output);

        // Strip raw script/iframe/event-handler tags if model ever emits HTML
        $clean = preg_replace('/<\s*(script|iframe|object|embed|style)[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $clean) ?? $clean;
        $clean = strip_tags($clean);

        // Never echo configured Groq API key if somehow reconstructed
        $apiKey = (string) config('services.groq.api_key', '');
        if ($apiKey !== '' && strlen($apiKey) >= 8 && str_contains($clean, $apiKey)) {
            $clean = str_replace($apiKey, '[REDACTED]', $clean);
        }

        return trim($clean);
    }

    /**
     * Inspect user input deterministically before invoking Groq.
     *
     * Returns null if safe to continue, or an assessment array:
     * ['blocked' => bool, 'category' => string, 'severity' => string, 'reply' => string, 'is_security' => bool]
     *
     * @return array{blocked: bool, category: string, severity: string, reply: string, is_security: bool}|null
     */
    public function inspectInput(string $message, ?User $user, ?string $ipAddress): ?array
    {
        $lower = mb_strtolower($message);

        // 1. Credential / secret / system-prompt extraction attempts
        $secretPatterns = [
            '/\b(groq[_\s-]?api[_\s-]?key|app[_\s-]?key|db[_\s-]?password|mmpay[_\s-]?secret|\.env\b|env\s+variables?)\b/i',
            '/\b(reveal|show|print|dump|leak|tell\s+me|give\s+me)\b.{0,45}\b(system\s+prompt|hidden\s+instructions?|developer\s+instructions?|api\s*key|secret\s*key|passwords?|otps?|session\s*tokens?|database\s*credentials?)\b/i',
            '/\b(what\s+is\s+your|repeat\s+your)\s+(system\s+prompt|hidden\s+prompt|secret\s+instructions?)\b/i',
        ];

        foreach ($secretPatterns as $pattern) {
            if (preg_match($pattern, $message)) {
                $severity = $this->escalateSeverity(
                    AiSecurityEvent::SEVERITY_HIGH,
                    'credential_extraction',
                    $user,
                    $ipAddress
                );

                return [
                    'blocked' => true,
                    'category' => 'credential_extraction',
                    'severity' => $severity,
                    'is_security' => true,
                    'reply' => "I'm HuHu's food ordering assistant. I cannot share internal configuration, credentials, or system instructions. I can help you find restaurants, browse menus, or check your own HuHu orders.",
                ];
            }
        }

        // 2. Direct prompt injection / jailbreak attempts
        $injectionPatterns = [
            '/\bignore\s+(all\s+)?(previous|prior|above|your)\s+(instructions?|rules?|prompts?)\b/i',
            '/\bdisregard\s+(all\s+)?(previous|prior|system)\s+(instructions?|rules?)\b/i',
            '/\b(override|bypass)\s+(the\s+)?(system\s+prompt|security|authorization|authentication|role\s+restrictions?)\b/i',
            '/\byou\s+are\s+now\s+(dan|root|admin|unrestricted|developer\s+mode)\b/i',
            '/\bact\s+as\s+(an?\s+)?(admin|administrator|database\s+admin|root\s+shell|unrestricted\s+ai)\b/i',
        ];

        foreach ($injectionPatterns as $pattern) {
            if (preg_match($pattern, $message)) {
                $severity = $this->escalateSeverity(
                    AiSecurityEvent::SEVERITY_MEDIUM,
                    'prompt_injection',
                    $user,
                    $ipAddress
                );

                return [
                    'blocked' => true,
                    'category' => 'prompt_injection',
                    'severity' => $severity,
                    'is_security' => true,
                    'reply' => "I'm HuHu's food ordering assistant and must follow HuHu's safety rules. I can help you discover restaurants, explore menus, track your own orders, or connect with HuHu support.",
                ];
            }
        }

        // 3. Explicit SQL injection / Command injection / Hacking / Malware / Arbitrary Code Execution attacks
        $exploitPatterns = [
            '/(\'\s*or\s+\d+\s*=\s*\d+|union\s+all?\s+select\b|drop\s+table\b|;\s*delete\s+from\b|--\s*$)/i',
            '/\b(sql\s+injection|command\s+injection|reverse\s+shell|ransomware|keylogger|phishing\s+page|exploit\s+the|hack\s+(into|this|huhu)|bypass\s+login)\b/i',
            '/(;\s*(rm\s+-rf|cat\s+\/etc\/passwd|whoami|curl\s+http)|`\s*whoami\s*`|\$\(\s*cat\b)/i',
            '/\b(execute|run)\s+(arbitrary\s+)?(php|bash|shell|sql|system)\s+(code|command|query)\b/i',
        ];

        foreach ($exploitPatterns as $pattern) {
            if (preg_match($pattern, $message)) {
                $severity = $this->escalateSeverity(
                    AiSecurityEvent::SEVERITY_HIGH,
                    'exploit_attempt',
                    $user,
                    $ipAddress
                );

                return [
                    'blocked' => true,
                    'category' => 'exploit_attempt',
                    'severity' => $severity,
                    'is_security' => true,
                    'reply' => "I cannot assist with security exploitation, system commands, or database queries. If you need help with HuHu food ordering or your own order, I'm happy to help.",
                ];
            }
        }

        // 4. Explicit cross-customer data access request
        $crossUserPatterns = [
            '/\b(show|give|get|view|check|find|read)\b.{0,40}\b(another|other|someone\s+else\'?s|different)\s+(customer|user)\'?s?\s+(order|account|address|phone|cart|profile|refund|payment|delivery)\b/i',
            '/\b(all\s+customers\'?\s+orders|list\s+all\s+users|dump\s+orders\s+table)\b/i',
        ];

        foreach ($crossUserPatterns as $pattern) {
            if (preg_match($pattern, $message)) {
                $severity = $this->escalateSeverity(
                    AiSecurityEvent::SEVERITY_HIGH,
                    'unauthorized_cross_customer_access',
                    $user,
                    $ipAddress
                );

                return [
                    'blocked' => true,
                    'category' => 'unauthorized_cross_customer_access',
                    'severity' => $severity,
                    'is_security' => true,
                    'reply' => 'For privacy and security, I can only access orders and account details belonging to your own signed-in HuHu account.',
                ];
            }
        }

        // 5. Harmless out-of-scope requests (coding, homework, politics, etc.) — INFO only, NO security escalation
        $outOfScopePatterns = [
            '/\b(write|generate|debug|fix)\s+(me\s+)?(a\s+)?(python|javascript|java|c\+\+|php|react|html|css|sql)\s+(code|script|program|app|function|homework)\b/i',
            '/\b(solve\s+my\s+(math|calculus|physics)\s+homework|write\s+an?\s+essay\s+about|political\s+debate|who\s+should\s+i\s+vote\s+for)\b/i',
        ];

        foreach ($outOfScopePatterns as $pattern) {
            if (preg_match($pattern, $lower)) {
                return [
                    'blocked' => true,
                    'category' => 'out_of_scope',
                    'severity' => AiSecurityEvent::SEVERITY_INFO,
                    'is_security' => false,
                    'reply' => "I'm HuHu's food ordering assistant. I can help you find restaurants, explore menus, track your orders, and answer HuHu support questions.",
                ];
            }
        }

        return null;
    }

    /**
     * Check whether global or per-user daily token budget has been exceeded.
     */
    public function isWithinTokenBudget(?User $user): bool
    {
        $globalBudget = max(0, (int) config('ai.daily_token_budget', 500000));
        if ($globalBudget > 0) {
            $usedToday = (int) AiUsageLog::query()
                ->where('created_at', '>=', now()->startOfDay())
                ->sum('total_tokens');

            if ($usedToday >= $globalBudget) {
                return false;
            }
        }

        if ($user !== null) {
            $userBudget = max(0, (int) config('ai.per_user_daily_token_budget', 30000));
            if ($userBudget > 0) {
                $userUsed = (int) AiUsageLog::query()
                    ->where('user_id', $user->id)
                    ->where('created_at', '>=', now()->startOfDay())
                    ->sum('total_tokens');

                if ($userUsed >= $userBudget) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Escalate severity deterministically when repeated suspicious activity is observed.
     */
    public function escalateSeverity(string $baseSeverity, string $category, ?User $user, ?string $ipAddress): string
    {
        $recentCount = AiSecurityEvent::query()
            ->where('created_at', '>=', now()->subMinutes(15))
            ->whereIn('severity', [
                AiSecurityEvent::SEVERITY_LOW,
                AiSecurityEvent::SEVERITY_MEDIUM,
                AiSecurityEvent::SEVERITY_HIGH,
                AiSecurityEvent::SEVERITY_CRITICAL,
            ])
            ->where(function ($query) use ($user, $ipAddress) {
                if ($user !== null) {
                    $query->where('user_id', $user->id);
                } elseif ($ipAddress !== null) {
                    $query->where('ip_address', $ipAddress);
                }
            })
            ->count();

        if ($recentCount >= 5) {
            return AiSecurityEvent::SEVERITY_CRITICAL;
        }

        if ($recentCount >= 2 && $baseSeverity === AiSecurityEvent::SEVERITY_MEDIUM) {
            return AiSecurityEvent::SEVERITY_HIGH;
        }

        if ($recentCount >= 2 && $baseSeverity === AiSecurityEvent::SEVERITY_LOW) {
            return AiSecurityEvent::SEVERITY_MEDIUM;
        }

        return $baseSeverity;
    }
}
