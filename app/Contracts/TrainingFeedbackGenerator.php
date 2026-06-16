<?php

namespace App\Contracts;

use App\Models\TrainingSession;

interface TrainingFeedbackGenerator
{
    /**
     * @return array{
     *     safety_level: string,
     *     strength: string,
     *     improvement: string,
     *     rewrite_hint: string,
     *     dimensions: array<string, int>
     * }
     */
    public function generate(TrainingSession $trainingSession): array;
}
