<?php

namespace App\Jobs;

use App\Actions\Analytics\RecordProductEvent;
use App\Jobs\Concerns\HasLlmProviderRateLimits;
use App\LlmOperation;
use App\Models\TrainingSession;
use App\Services\Training\LlmTrainingConversationGenerator;
use App\Services\Training\TrainingLlmUsageManager;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateTrainingReport implements ShouldBeUnique, ShouldQueue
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

    public function __construct(public readonly string $trainingSessionId)
    {
        $this->onQueue('training');
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return ['training', 'training-session:'.$this->trainingSessionId, 'operation:report'];
    }

    public function handle(
        LlmTrainingConversationGenerator $generator,
        TrainingLlmUsageManager $usageManager,
        ?RecordProductEvent $recordProductEvent = null,
    ): void {
        $trainingSession = TrainingSession::query()
            ->with(['scenario', 'rounds', 'user'])
            ->findOrFail($this->trainingSessionId);

        if ($trainingSession->status !== TrainingSession::STATUS_REPORT_PROCESSING) {
            return;
        }

        $result = $generator->report(
            $trainingSession,
            usageContext: $usageManager->context(
                $trainingSession,
                LlmOperation::TrainingReport,
                $trainingSession->id,
                attempt: $this->attempts(),
            ),
        );

        $trainingSession->forceFill([
            'status' => TrainingSession::STATUS_COMPLETED,
            'report' => $result->report,
            'feedback_provider' => $result->provider,
            'feedback_model' => $result->model,
            'prompt_version' => $result->promptVersion,
            'feedback_error' => null,
            'report_generated_at' => now(),
            'completed_at' => now(),
        ])->save();

        if ($recordProductEvent !== null) {
            $recordProductEvent(
                event: 'training.session_completed',
                user: $trainingSession->user,
                metadata: [
                    'training_session_id' => $trainingSession->id,
                    'completed_rounds' => $trainingSession->completed_rounds,
                    'end_reason' => $trainingSession->end_reason,
                ],
                visitorId: $trainingSession->visitor_id,
            );
        }
    }

    public function uniqueId(): string
    {
        return $this->trainingSessionId;
    }

    public function failed(?Throwable $exception): void
    {
        TrainingSession::query()
            ->whereKey($this->trainingSessionId)
            ->where('status', TrainingSession::STATUS_REPORT_PROCESSING)
            ->update([
                'status' => TrainingSession::STATUS_FAILED,
                'feedback_error' => '训练报告生成失败，请稍后重试。',
                'updated_at' => now(),
            ]);

        Log::error('Training report generation job failed.', [
            'training_session_id' => $this->trainingSessionId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
