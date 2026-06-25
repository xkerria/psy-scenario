<?php

return [
    'device_cookie' => env('RISK_DEVICE_COOKIE', 'risk_device_id'),

    'request_body_max_bytes' => (int) env('RISK_REQUEST_BODY_MAX_BYTES', 16 * 1024),

    'captcha' => [
        'expires_seconds' => (int) env('LOCAL_CAPTCHA_EXPIRES_SECONDS', 600),
    ],

    'repeat_content' => [
        'window_seconds' => (int) env('RISK_REPEAT_CONTENT_WINDOW_SECONDS', 600),
        'max_attempts' => (int) env('RISK_REPEAT_CONTENT_MAX_ATTEMPTS', 3),
    ],

    'device_accounts' => [
        'window_hours' => (int) env('RISK_DEVICE_ACCOUNTS_WINDOW_HOURS', 24),
        'max_accounts' => (int) env('RISK_DEVICE_ACCOUNTS_MAX_ACCOUNTS', 3),
    ],
];
