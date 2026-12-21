<?php

return [

    'code_length' => 6,

    'ttl_seconds' => (int) env('OTP_TTL_SECONDS', 300),

    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),

    'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),

    'pending_registration_ttl_minutes' => (int) env('OTP_PENDING_REG_TTL_MINUTES', 60),

    'order_phone_verification_ttl_minutes' => (int) env('OTP_ORDER_PHONE_TTL_MINUTES', 30),

    'default_country_code' => env('OTP_DEFAULT_COUNTRY_CODE', '+95'),

    'sms' => [
        'driver' => env('SMS_DRIVER', 'unavailable'),
        'webhook_url' => env('SMS_WEBHOOK_URL'),
        'webhook_token' => env('SMS_WEBHOOK_TOKEN'),
        'sender_id' => env('SMS_SENDER_ID', 'ApexSynergy'),
        'timeout_seconds' => (int) env('SMS_TIMEOUT_SECONDS', 10),
        'textbee' => [
            'api_key' => env('TEXTBEE_API_KEY'),
            'device_id' => env('TEXTBEE_DEVICE_ID'),
            'base_url' => env('TEXTBEE_BASE_URL', 'https://api.textbee.dev/api/v1'),
        ],
    ],

];
