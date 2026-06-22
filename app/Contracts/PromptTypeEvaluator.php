<?php

namespace App\Contracts;

use App\Data\Llm\LlmUsageContext;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\PromptType;

interface PromptTypeEvaluator
{
    public function type(): PromptType;

    /**
     * Generate output for a prompt test case.
     *
     * @return array{prompt_version: string, provider: string, model: string, output: array<string, mixed>}
     */
    public function evaluate(
        PromptTestCase $case,
        bool $useLive,
        ?PromptTemplate $template,
        ?LlmUsageContext $usageContext = null,
    ): array;

    /**
     * Validate the output against expected behaviors.
     *
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $expect
     * @param  array<string, mixed>  $results
     */
    public function validate(array $output, array $expect, array &$results): void;
}
