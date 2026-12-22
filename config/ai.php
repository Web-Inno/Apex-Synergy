<?php

return [
    'enabled' => filter_var(env('HUHU_AI_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'provider' => 'groq',

    // Default production model for Free & Developer tiers (tool-calling supported).
    // Alternative higher-capacity model (if available on your Groq tier): openai/gpt-oss-120b
    'model' => env('GROQ_MODEL', 'openai/gpt-oss-20b'),
    // Leave fallback blank unless explicitly configured and verified on your Groq account tier.
    'fallback_model' => env('GROQ_FALLBACK_MODEL', ''),

    'connect_timeout_seconds' => (int) env('HUHU_AI_CONNECT_TIMEOUT', 5),
    'timeout_seconds' => (int) env('HUHU_AI_TIMEOUT', 15),
    'max_retries' => (int) env('HUHU_AI_MAX_RETRIES', 1),
    'max_tokens' => (int) env('HUHU_AI_MAX_TOKENS', 700),
    'temperature' => (float) env('HUHU_AI_TEMPERATURE', 0.25),

    // Conversation & input guardrails
    'max_message_length' => (int) env('HUHU_AI_MAX_MESSAGE_LENGTH', 1000),
    'history_window_messages' => (int) env('HUHU_AI_HISTORY_WINDOW', 8),
    'max_tool_iterations' => (int) env('HUHU_AI_MAX_TOOL_ITERATIONS', 3),
    'pending_action_ttl_minutes' => (int) env('HUHU_AI_ACTION_TTL_MINUTES', 10),
    'retention_days' => (int) env('HUHU_AI_RETENTION_DAYS', 30),

    // Rate limits & daily token budget
    'guest_rate_limit_per_minute' => (int) env('HUHU_AI_GUEST_RPM', 10),
    'customer_rate_limit_per_minute' => (int) env('HUHU_AI_CUSTOMER_RPM', 20),
    'daily_token_budget' => (int) env('HUHU_AI_DAILY_TOKEN_BUDGET', 500000),
    'per_user_daily_token_budget' => (int) env('HUHU_AI_USER_DAILY_TOKEN_BUDGET', 30000),

    // Admin escalation & notifications (never hardcode a real email address)
    'escalation_email' => env('HUHU_AI_ESCALATION_EMAIL'),
    'alert_email_throttle_minutes' => (int) env('HUHU_AI_ALERT_THROTTLE_MINUTES', 30),
    'provider_failure_alert_threshold' => (int) env('HUHU_AI_FAILURE_ALERT_THRESHOLD', 5),
];
