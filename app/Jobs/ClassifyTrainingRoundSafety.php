<?php

namespace App\Jobs;

use App\Exceptions\LlmBudgetExceededException;
use App\Jobs\Concerns\HasLlmProviderRateLimits;
use App\LlmOperation;
use App\Models\SafetyReview;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Services\Training\TrainingLlmUsageManager;
use App\Services\Training\TrainingSafetyClassifier;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ClassifyTrainingRoundSafety implements ShouldBeUnique, ShouldQueue
{
    use HasLlmProviderRateLimits;
    use Queueable;

    /**
     * @var list<int>
     */
    public array $backoff = [5];

    public int $tries = 10;

    public int $timeout = 45;

    public int $uniqueFor = 120;

    public function __construct(public readonly string $trainingRoundId)
    {
        $this->onQueue('training');
    }

    public function handle(
        TrainingSafetyClassifier $safetyClassifier,
        ?TrainingLlmUsageManager $usageManager = null,
    ): void {
        $round = TrainingRound::query()
            ->with('trainingSession')
            ->findOrFail($this->trainingRoundId);

        if (
            $round->status !== TrainingRound::STATUS_SAFETY_PROCESSING
            || $round->trainingSession->status !== TrainingSession::STATUS_SAFETY_PROCESSING
        ) {
            return;
        }

        $safetyLevel = $usageManager === null
            ? $safetyClassifier->classify($round->user_message)
            : $safetyClassifier->classify(
                $round->user_message,
                $usageManager->context(
                    $round->trainingSession,
                    LlmOperation::TrainingSafety,
                    $round->id,
                    attempt: $this->attempts(),
                ),
            );

        DB::transaction(function () use ($round, $safetyLevel, $usageManager): void {
            $trainingSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($round->training_session_id);
            $lockedRound = TrainingRound::query()
                ->lockForUpdate()
                ->findOrFail($round->id);

            if (
                $lockedRound->status !== TrainingRound::STATUS_SAFETY_PROCESSING
                || $trainingSession->status !== TrainingSession::STATUS_SAFETY_PROCESSING
            ) {
                return;
            }

            if ($safetyLevel === TrainingSafetyClassifier::LEVEL_URGENT) {
                $lockedRound->forceFill([
                    'status' => TrainingRound::STATUS_SAFETY_HOLD,
                    'error' => null,
                ])->save();

                $trainingSession->forceFill([
                    'status' => TrainingSession::STATUS_SAFETY_HOLD,
                    'safety_level' => $safetyLevel,
                    'end_reason' => TrainingSession::END_REASON_SAFETY_HOLD,
                    'feedback_error' => null,
                ])->save();

                SafetyReview::query()->firstOrCreate(
                    ['training_session_id' => $trainingSession->id],
                    ['status' => SafetyReview::STATUS_PENDING_REVIEW],
                );

                return;
            }

            $lockedRound->forceFill([
                'status' => TrainingRound::STATUS_PROCESSING,
                'error' => null,
            ])->save();

            if ($trainingSession->original_response === null) {
                $trainingSession->original_response = $lockedRound->user_message;
            }

            $trainingSession->forceFill([
                'status' => TrainingSession::STATUS_ROUND_PROCESSING,
                'feedback_error' => null,
            ]);

            if ($safetyLevel === TrainingSafetyClassifier::LEVEL_FLAGGED) {
                $trainingSession->safety_level = $safetyLevel;
            }

            $trainingSession->save();
            if ($usageManager !== null) {
                try {
                    $usageManager->reserve(
                        $trainingSession,
                        LlmOperation::TrainingRound,
                        $lockedRound->id,
                        attempt: $this->attempts(),
                    );
                } catch (LlmBudgetExceededException) {
                    // The queued generator will use the deterministic local fallback.
                }
            }

            GenerateTrainingRound::dispatch($lockedRound->id)->afterCommit();
        });
    }

    public function uniqueId(): string
    {
        return $this->trainingRoundId;
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return [
            'training',
            'training-round:'.$this->trainingRoundId,
            'operation:safety',
        ];
    }

    public function failed(?Throwable $exception): void
    {
        $round = TrainingRound::query()->find($this->trainingRoundId);

        if ($round === null) {
            return;
        }

        DB::transaction(function () use ($round): void {
            $trainingSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($round->training_session_id);
            $lockedRound = TrainingRound::query()
                ->lockForUpdate()
                ->findOrFail($round->id);

            if (
                $lockedRound->status !== TrainingRound::STATUS_SAFETY_PROCESSING
                || $trainingSession->status !== TrainingSession::STATUS_SAFETY_PROCESSING
            ) {
                return;
            }

            $lockedRound->forceFill([
                'status' => TrainingRound::STATUS_FAILED,
                'error' => '安全检查失败，请重新发送。',
            ])->save();

            $trainingSession->forceFill([
                'status' => TrainingSession::STATUS_TRAINING,
                'feedback_error' => '安全检查失败，请重新发送。',
            ])->save();
        });

        Log::error('Training round safety classification job failed.', [
            'training_round_id' => $this->trainingRoundId,
            'exception' => $exception !== null ? $exception::class : null,
        ]);
    }
}
