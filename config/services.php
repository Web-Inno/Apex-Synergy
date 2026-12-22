<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),

        // Optional override. When null, the callback URI is derived from the
        // current request (see SocialAuthController::redirectUri) so the
        // localhost / 127.0.0.1 / production hosts all resolve correctly.
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'sms' => [
        // "log" writes SMS messages to storage/logs/laravel.log for local dev.
        // Set SMS_DRIVER=twilio or SMS_DRIVER=textbee and fill the values below for real SMS.
        'driver' => env('SMS_DRIVER', 'log'),

        'twilio' => [
            'account_sid' => env('TWILIO_ACCOUNT_SID'),
            'auth_token' => env('TWILIO_AUTH_TOKEN'),
            'from' => env('TWILIO_FROM'),
        ],
    ],

    'mmpay' => [
        'app_id' => env('MMPAY_APP_ID'),
        'publishable_key' => env('MMPAY_PUBLISHABLE_KEY'),
        'secret_key' => env('MMPAY_SECRET_KEY'),
        'api_base_url' => env('MMPAY_API_BASE_URL', 'https://api.myanmyanpay.com/v1'),
        'sdk_url' => env('MMPAY_SDK_URL', 'https://api.myanmyanpay.com/sdk/mmpay-sdk.js'),
        'mode' => env('MMPAY_MODE', 'sandbox'),
    ],

    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
        'base_url' => env('GROQ_API_BASE_URL', 'https://api.groq.com/openai/v1'),
    ],

];
