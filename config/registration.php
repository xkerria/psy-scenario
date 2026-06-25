<?php

return [
    'consent_version' => env('REGISTRATION_CONSENT_VERSION', '2026-06-24'),
    'terms_version' => env('REGISTRATION_TERMS_VERSION', '2026-06-22'),
    'privacy_version' => env('REGISTRATION_PRIVACY_VERSION', '2026-06-22'),
    'ai_usage_version' => env('REGISTRATION_AI_USAGE_VERSION', '2026-06-24'),

    'rate_limits' => [
        'per_ip_per_hour' => (int) env('REGISTRATION_PER_IP_PER_HOUR', 5),
        'per_email_per_hour' => (int) env('REGISTRATION_PER_EMAIL_PER_HOUR', 3),
    ],

    'blocked_email_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env(
            'REGISTRATION_BLOCKED_EMAIL_DOMAINS',
            'mailinator.com,mailinator2.com,mailinator.org,guerrillamail.com,guerrillamail.org,guerrillamail.net,guerrillamail.de,10minutemail.com,10minutemail.net,temp-mail.org,tempemail.net,tempmail.net,yopmail.com,trashmail.com,maildrop.cc,getnada.com,throwaway.email,dispostable.com,moakt.com,burnermail.com,spamgourmet.com,emailondeck.com,guerrillamail.info,guerrillamail.biz,sharklasers.com,grr.la',
        )),
    ))),

    'turnstile' => [
        'enabled' => (bool) env('TURNSTILE_ENABLED', false),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => env(
            'TURNSTILE_VERIFY_URL',
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ),
    ],
];
