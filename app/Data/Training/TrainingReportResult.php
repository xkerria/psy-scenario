<?php

namespace App\Data\Training;

class TrainingReportResult
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(
        public readonly array $report,
        public readonly string $provider,
        public readonly string $model,
        public readonly string $promptVersion,
    ) {}
}
