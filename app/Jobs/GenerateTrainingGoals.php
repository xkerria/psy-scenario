<?php

namespace App\Jobs;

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

class GenerateTrainingGoals implements ShouldBeUnique, ShouldQueue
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
        return ['training', 'training-session:'.$this->trainingSessionId, 'operation:goals'];
    }

    public function handle(
        LlmTrainingConversationGenerator $generator,
        TrainingLlmUsageManager $usageManager,
    ): void {
        $trainingSession = TrainingSession::query()
            ->with('scenario')
            ->findOrFail($this->trainingSessionId);

        if ($trainingSession->status !== TrainingSession::STATUS_GENERATING_GOALS) {
            return;
        }

        $result = $generator->goals(
            $trainingSession,
            usageContext: $usageManager->context(
                $trainingSession,
                LlmOperation::TrainingGoals,
                $trainingSession->id,
                attempt: $this->attempts(),
            ),
        );

        $trainingSession->forceFill([
            'status' => TrainingSession::STATUS_SELECTING_GOAL,
            'goal_options' => $result->goals,
            'feedback_provider' => $result->provider,
            'feedback_model' => $result->model,
            'prompt_version' => $result->promptVersion,
            'feedback_error' => null,
        ])->save();
    }

    public function uniqueId(): string
    {
        return $this->trainingSessionId;
    }

    public function failed(?Throwable $exception): void
    {
        TrainingSession::query()
            ->whereKey($this->trainingSessionId)
            ->where('status', TrainingSession::STATUS_GENERATING_GOALS)
            ->update([
                'status' => TrainingSession::STATUS_FAILED,
                'feedback_error' => '沟通目标生成失败，请重新开始训练。',
                'updated_at' => now(),
            ]);

        Log::error('Training goal generation job failed.', [
            'training_session_id' => $this->trainingSessionId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
