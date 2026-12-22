<?php

return [
    'cookie_name' => 'huhu_cookie_consent',

    'policy_version' => env('COOKIE_CONSENT_VERSION', '1.0.0'),

    'duration_days' => (int) env('COOKIE_CONSENT_DURATION_DAYS', 180),
];
