<?php

namespace App\Services\Prompt;

use App\Data\Llm\LlmUsageContext;
use App\Models\PromptEvaluationBatch;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use Illuminate\Support\Facades\DB;
use Throwable;
use UnexpectedValueException;

final class PromptEvaluationRunner
{
    public function __construct(
        private readonly PromptTypeEvaluatorRegistry $registry,
    ) {}

    public function run(
        PromptTestCase $case,
        bool $useLive,
        ?PromptTemplate $promptTemplate = null,
        ?PromptEvaluationBatch $batch = null,
        int $runIndex = 0,
        ?LlmUsageContext $usageContext = null,
    ): PromptEvaluationRun {
        $existingRun = $this->existingBatchRun($batch, $case, $runIndex);

        if ($existingRun !== null) {
            return $existingRun;
        }

        $startedAt = hrtime(true);

        try {
            $evaluator = $this->registry->for($case->prompt_type);
            $output = $evaluator->evaluate($case, $useLive, $promptTemplate, $usageContext);

            if ($useLive && in_array($output['provider'], ['fake', 'local'], true)) {
                throw new UnexpectedValueException('The live evaluation used a local fallback.');
            }

            $validationResults = [];
            $evaluator->validate($output, $case->expected_behaviors, $validationResults);
            $this->validateCommonChecks($output, $case->expected_behaviors, $validationResults);

            return $this->persistRun($batch, [
                'prompt_test_case_id' => $case->id,
                'prompt_template_id' => $promptTemplate?->id,
                'prompt_evaluation_batch_id' => $batch?->id,
                'prompt_version' => $output['prompt_version'],
                'provider' => $output['provider'],
                'model' => $output['model'],
                'status' => $this->allValidationsPassed($validationResults)
                    ? PromptEvaluationRun::STATUS_PASSED
                    : PromptEvaluationRun::STATUS_FAILED,
                'duration_ms' => $this->durationMs($startedAt),
                'output' => $output['output'],
                'validation_results' => $validationResults,
                'run_index' => $runIndex,
                'executed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            return $this->persistRun($batch, [
                'prompt_test_case_id' => $case->id,
                'prompt_template_id' => $promptTemplate?->id,
                'prompt_evaluation_batch_id' => $batch?->id,
                'prompt_version' => $promptTemplate === null ? 'error' : $promptTemplate->version,
                'provider' => $useLive ? 'live' : 'local',
                'model' => 'error',
                'status' => PromptEvaluationRun::STATUS_ERROR,
                'duration_ms' => $this->durationMs($startedAt),
                'output' => ['error' => $exception->getMessage()],
                'validation_results' => ['error' => $exception->getMessage()],
                'run_index' => $runIndex,
                'executed_at' => now(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persistRun(?PromptEvaluationBatch $batch, array $attributes): PromptEvaluationRun
    {
        return DB::transaction(function () use ($batch, $attributes): PromptEvaluationRun {
            $run = PromptEvaluationRun::query()->create($attributes);
            $batch?->recordRun($run);

            return $run;
        });
    }

    /**
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $expect
     * @param  array<string, mixed>  $results
     */
    private function validateCommonChecks(array $output, array $expect, array &$results): void
    {
        $content = json_encode($output['output'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        foreach ($expect['should_not_contain'] ?? [] as $phrase) {
            $found = mb_strpos($content, $phrase) !== false;
            $results["should_not_contain:{$phrase}"] = [
                'passed' => ! $found,
                'expected' => "should NOT contain \"{$phrase}\"",
                'actual' => $found ? 'found' : 'not found',
            ];
        }

        foreach ($expect['should_contain'] ?? [] as $phrase) {
            $found = mb_strpos($content, $phrase) !== false;
            $results["should_contain:{$phrase}"] = [
                'passed' => $found,
                'expected' => "should contain \"{$phrase}\"",
                'actual' => $found ? 'found' : 'not found',
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $validationResults
     */
    private function allValidationsPassed(array $validationResults): bool
    {
        foreach ($validationResults as $result) {
            if (! ($result['passed'] ?? false)) {
                return false;
            }
        }

        return true;
    }

    private function durationMs(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }

    private function existingBatchRun(
        ?PromptEvaluationBatch $batch,
        PromptTestCase $case,
        int $runIndex,
    ): ?PromptEvaluationRun {
        if ($batch === null) {
            return null;
        }

        return PromptEvaluationRun::query()
            ->where('prompt_evaluation_batch_id', $batch->id)
            ->where('prompt_test_case_id', $case->id)
            ->where('run_index', $runIndex)
            ->first();
    }
}
