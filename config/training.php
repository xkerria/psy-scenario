<?php

return [
    'default_max_rounds' => (int) env('TRAINING_MAX_ROUNDS', 5),
    'daily_session_limit' => (int) env('TRAINING_DAILY_SESSION_LIMIT', 3),
    'min_rounds' => 1,
    'max_rounds' => 20,
    'processing_timeout' => (int) env('TRAINING_PROCESSING_TIMEOUT', 120),
];
