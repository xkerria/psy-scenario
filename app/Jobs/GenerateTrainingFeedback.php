<?php

namespace App\Jobs;

use App\Contracts\TrainingFeedbackGenerator;
use App\Models\TrainingSession;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateTrainingFeedback implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 45;

    public int $uniqueFor = 120;

    /**
     * @var list<int>
     */
    public array $backoff = [5];

    public function __construct(public readonly string $trainingSessionId) {}

    /**
     * Execute the job.
     */
    public function handle(TrainingFeedbackGenerator $feedbackGenerator): void
    {
        $trainingSession = TrainingSession::query()
            ->with(['topic', 'scenario'])
            ->findOrFail($this->trainingSessionId);

        if ($trainingSession->status !== TrainingSession::STATUS_PROCESSING) {
            return;
        }

        $trainingSession->forceFill([
            'feedback_started_at' => now(),
            'feedback_error' => null,
        ])->save();

        $feedbackResult = $feedbackGenerator->generate($trainingSession);

        $trainingSession->forceFill([
            'status' => TrainingSession::STATUS_FEEDBACK_READY,
            'feedback' => $feedbackResult->feedback,
            'feedback_provider' => $feedbackResult->provider,
            'feedback_model' => $feedbackResult->model,
            'prompt_version' => $feedbackResult->promptVersion,
            'feedback_generated_at' => now(),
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
            ->where('status', TrainingSession::STATUS_PROCESSING)
            ->update([
                'status' => TrainingSession::STATUS_FEEDBACK_FAILED,
                'feedback_error' => 'AI 反馈生成失败，请重新开始训练。',
                'updated_at' => now(),
            ]);

        Log::error('Training feedback job failed.', [
            'training_session_id' => $this->trainingSessionId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
