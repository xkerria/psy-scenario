<?php

return [
    'default_max_rounds' => (int) env('TRAINING_MAX_ROUNDS', 5),
    'llm_mode' => env('TRAINING_LLM_MODE', 'live'),
    'hourly_session_limit' => (int) env('TRAINING_HOURLY_SESSION_LIMIT', 3),
    'daily_session_limit' => (int) env('TRAINING_DAILY_SESSION_LIMIT', 3),
    'monthly_session_limit' => (int) env('TRAINING_MONTHLY_SESSION_LIMIT', 30),
    'daily_token_limit' => (int) env('TRAINING_DAILY_TOKEN_LIMIT', 50000),
    'monthly_token_limit' => (int) env('TRAINING_MONTHLY_TOKEN_LIMIT', 500000),
    'ip_hourly_request_limit' => (int) env('TRAINING_IP_HOURLY_REQUEST_LIMIT', 20),
    'max_processing_sessions_per_user' => (int) env('TRAINING_MAX_PROCESSING_SESSIONS_PER_USER', 2),
    'site_daily_token_budget' => (int) env('LLM_DAILY_TOKEN_BUDGET', 100000),
    'min_rounds' => 1,
    'max_rounds' => 20,
    'processing_timeout' => (int) env('TRAINING_PROCESSING_TIMEOUT', 120),
];
