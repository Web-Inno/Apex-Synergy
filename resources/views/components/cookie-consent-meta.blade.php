@php
    $cookieConsentConfig = [
        'cookieName' => config('cookie_consent.cookie_name', 'huhu_cookie_consent'),
        'policyVersion' => config('cookie_consent.policy_version', '1.0.0'),
        'durationDays' => (int) config('cookie_consent.duration_days', 180),
    ];
@endphp
<meta name="cookie-consent-config" content='@json($cookieConsentConfig)'>
