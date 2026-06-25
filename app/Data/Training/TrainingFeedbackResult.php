<?php

namespace App\Data\Training;

final readonly class TrainingFeedbackResult
{
    /**
     * @param  array{
     *     safety_level: string,
     *     strength: string,
     *     improvement: string,
     *     rewrite_hint: string,
     *     suggested_response: string,
     *     next_step: string,
     *     source_notice?: string,
     *     dimensions: array<string, int>
     * }  $feedback
     */
    public function __construct(
        public array $feedback,
        public string $provider,
        public string $model,
        public string $promptVersion,
    ) {}
}
