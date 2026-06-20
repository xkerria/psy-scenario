<?php

namespace App\Jobs;

use App\Services\Training\SafetyKeywordGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class RegenerateSafetyKeywords implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $maxExceptions = 1;

    public function __construct(
        private readonly ?string $category = null,
    ) {}

    public function handle(SafetyKeywordGenerator $keywordGenerator): void
    {
        try {
            $result = $keywordGenerator->generate($this->category);
            $total = $keywordGenerator->persist($result, $this->category);
        } catch (Throwable $e) {
            Log::error('RegenerateSafetyKeywords: LLM call failed.', [
                'exception' => $e::class,
            ]);

            return;
        }

        Log::info("RegenerateSafetyKeywords: Generated {$total} keywords.", [
            'category' => $this->category ?? 'all',
            'prompt_version' => $result->promptVersion,
            'provider' => $result->provider,
            'model' => $result->model,
        ]);
    }
}
