<?php

return [
    'default_max_rounds' => (int) env('TRAINING_MAX_ROUNDS', 5),
    'min_rounds' => 1,
    'max_rounds' => 20,
    'processing_timeout' => (int) env('TRAINING_PROCESSING_TIMEOUT', 120),
];
