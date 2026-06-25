<?php

namespace App\Data\Training;

class TrainingRoundResult
{
    /**
     * @param  array{
     *     score: int,
     *     strength: string,
     *     improvement: string,
     *     next_hint: string,
     *     dimensions: array<string, int>
     * }  $coachFeedback
     */
    public function __construct(
        public readonly string $roleplayResponse,
        public readonly array $coachFeedback,
        public readonly string $provider,
        public readonly string $model,
        public readonly string $promptVersion,
    ) {}
}
