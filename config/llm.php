<?php

return [
    'connect_timeout' => (int) env('LLM_CONNECT_TIMEOUT', 3),
    'timeout' => (int) env('LLM_TIMEOUT', 15),
    'retry_delays' => [300],
    'max_tokens' => (int) env('LLM_MAX_TOKENS', 900),
    'monthly_token_budget' => (int) env('LLM_MONTHLY_TOKEN_BUDGET', 1000000),
];
