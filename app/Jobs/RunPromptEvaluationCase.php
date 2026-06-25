<?php

namespace App\Jobs;

use App\Jobs\Concerns\HasLlmProviderRateLimits;
use App\LlmOperation;
use App\Models\PromptEvaluationBatch;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTestCase;
use App\Services\Llm\LlmUsageReservationManager;
use App\Services\Prompt\PromptEvaluationRunner;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class RunPromptEvaluationCase implements ShouldBeUnique, ShouldQueue
{
    use HasLlmProviderRateLimits;
    use Queueable;

    public int $tries = 10;

    public int $timeout = 45;

    public int $uniqueFor = 120;

    /**
     * @var list<int>
     */
    public array $backoff = [5];

    public function __construct(
        public readonly string $promptEvaluationBatchId,
        public readonly string $promptTestCaseId,
    ) {
        $this->onQueue('evaluations');
    }

    public function handle(
        PromptEvaluationRunner $runner,
        ?LlmUsageReservationManager $reservationManager = null,
    ): void {
        $batch = PromptEvaluationBatch::query()
            ->with('promptTemplate')
            ->findOrFail($this->promptEvaluationBatchId);

        if ($batch->status === PromptEvaluationBatch::STATUS_COMPLETED) {
            return;
        }

        $testCase = PromptTestCase::query()->findOrFail($this->promptTestCaseId);

        $runner->run(
            case: $testCase,
            useLive: $batch->mode === PromptEvaluationBatch::MODE_LIVE,
            promptTemplate: $batch->promptTemplate,
            batch: $batch,
            usageContext: $batch->mode === PromptEvaluationBatch::MODE_LIVE
                && $reservationManager !== null
                ? $reservationManager->context(
                    LlmOperation::PromptEvaluation,
                    "{$batch->id}:{$testCase->id}",
                )
                : null,
        );
    }

    public function uniqueId(): string
    {
        return $this->promptEvaluationBatchId.':'.$this->promptTestCaseId;
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return [
            'prompt-evaluation',
            'prompt-evaluation-batch:'.$this->promptEvaluationBatchId,
            'prompt-test-case:'.$this->promptTestCaseId,
        ];
    }

    public function failed(?Throwable $exception): void
    {
        $batch = PromptEvaluationBatch::query()->find($this->promptEvaluationBatchId);
        $testCase = PromptTestCase::query()->find($this->promptTestCaseId);

        if ($batch === null || $testCase === null || $batch->status === PromptEvaluationBatch::STATUS_COMPLETED) {
            return;
        }

        $run = PromptEvaluationRun::query()->create([
            'prompt_test_case_id' => $testCase->id,
            'prompt_template_id' => $batch->prompt_template_id,
            'prompt_evaluation_batch_id' => $batch->id,
            'prompt_version' => $batch->promptTemplate->version,
            'provider' => $batch->mode,
            'model' => 'error',
            'status' => PromptEvaluationRun::STATUS_ERROR,
            'output' => ['error' => '评估任务执行失败。'],
            'validation_results' => ['error' => '评估任务执行失败。'],
            'executed_at' => now(),
        ]);

        $batch->recordRun($run);

        Log::error('Prompt evaluation case job failed.', [
            'prompt_evaluation_batch_id' => $batch->id,
            'prompt_test_case_id' => $testCase->id,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
