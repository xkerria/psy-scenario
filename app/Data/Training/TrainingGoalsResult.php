<?php

namespace App\Data\Training;

class TrainingGoalsResult
{
    /**
     * @param  list<array{value: string, label: string, description: string}>  $goals
     */
    public function __construct(
        public readonly array $goals,
        public readonly string $provider,
        public readonly string $model,
        public readonly string $promptVersion,
    ) {}
}
