<?php

namespace App\Data\Training;

final readonly class SafetyClassificationResult
{
    public function __construct(
        public string $level,
        public string $reason,
        public string $promptVersion,
        public string $provider,
        public string $model,
    ) {}
}
