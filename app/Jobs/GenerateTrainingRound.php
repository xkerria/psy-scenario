<?php

namespace App\Jobs;

use App\Actions\Analytics\RecordProductEvent;
use App\Exceptions\LlmBudgetExceededException;
use App\Jobs\Concerns\HasLlmProviderRateLimits;
use App\LlmOperation;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Services\Training\LlmTrainingConversationGenerator;
use App\Services\Training\TrainingLlmUsageManager;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateTrainingRound implements ShouldBeUnique, ShouldQueue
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

    public function __construct(public readonly string $trainingRoundId)
    {
        $this->onQueue('training');
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return ['training', 'training-round:'.$this->trainingRoundId, 'operation:round'];
    }

    public function handle(
        LlmTrainingConversationGenerator $generator,
        TrainingLlmUsageManager $usageManager,
        ?RecordProductEvent $recordProductEvent = null,
    ): void {
        $round = TrainingRound::query()
            ->with(['trainingSession.scenario', 'trainingSession.rounds', 'trainingSession.user'])
            ->findOrFail($this->trainingRoundId);

        if (
            $round->status !== TrainingRound::STATUS_PROCESSING
            || $round->trainingSession->status !== TrainingSession::STATUS_ROUND_PROCESSING
        ) {
            return;
        }

        $result = $generator->round(
            $round->trainingSession,
            $round,
            usageContext: $usageManager->context(
                $round->trainingSession,
                LlmOperation::TrainingRound,
                $round->id,
                attempt: $this->attempts(),
            ),
        );
        $shouldGenerateReport = false;
        $didCompleteRound = false;

        DB::transaction(function () use ($round, $result, &$shouldGenerateReport, &$didCompleteRound): void {
            $lockedRound = TrainingRound::query()->lockForUpdate()->findOrFail($round->id);
            $trainingSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($round->training_session_id);

            if (
                $lockedRound->status !== TrainingRound::STATUS_PROCESSING
                || $trainingSession->status !== TrainingSession::STATUS_ROUND_PROCESSING
            ) {
                return;
            }

            $lockedRound->forceFill([
                'status' => TrainingRound::STATUS_COMPLETED,
                'roleplay_response' => $result->roleplayResponse,
                'coach_feedback' => $result->coachFeedback,
                'feedback_provider' => $result->provider,
                'feedback_model' => $result->model,
                'prompt_version' => $result->promptVersion,
                'error' => null,
                'generated_at' => now(),
            ])->save();

            $trainingSession->forceFill([
                'completed_rounds' => $lockedRound->round_number,
                'feedback_provider' => $result->provider,
                'feedback_model' => $result->model,
                'prompt_version' => $result->promptVersion,
                'feedback_error' => null,
            ]);

            if ($lockedRound->round_number >= $trainingSession->max_rounds) {
                $trainingSession->forceFill([
                    'status' => TrainingSession::STATUS_REPORT_PROCESSING,
                    'end_reason' => TrainingSession::END_REASON_ROUND_LIMIT,
                    'report_started_at' => now(),
                ]);
                $shouldGenerateReport = true;
            } else {
                $trainingSession->status = TrainingSession::STATUS_TRAINING;
            }

            $trainingSession->save();
            $didCompleteRound = true;
        });

        if ($didCompleteRound && $recordProductEvent !== null) {
            $recordProductEvent(
                event: 'training.round_completed',
                user: $round->trainingSession->user,
                metadata: [
                    'training_session_id' => $round->training_session_id,
                    'round_number' => $round->round_number,
                ],
                visitorId: $round->trainingSession->visitor_id,
            );
        }

        if ($shouldGenerateReport) {
            try {
                $usageManager->reserve(
                    $round->trainingSession,
                    LlmOperation::TrainingReport,
                    $round->training_session_id,
                    attempt: $this->attempts(),
                );
            } catch (LlmBudgetExceededException) {
                // The queued generator will use the deterministic local fallback.
            }

            GenerateTrainingReport::dispatch($round->training_session_id)->afterCommit();
        }
    }

    public function uniqueId(): string
    {
        return $this->trainingRoundId;
    }

    public function failed(?Throwable $exception): void
    {
        $round = TrainingRound::query()->find($this->trainingRoundId);

        if ($round === null) {
            return;
        }

        DB::transaction(function () use ($round): void {
            TrainingRound::query()
                ->whereKey($round->id)
                ->where('status', TrainingRound::STATUS_PROCESSING)
                ->update([
                    'status' => TrainingRound::STATUS_FAILED,
                    'error' => '本轮回应生成失败，请重试。',
                    'updated_at' => now(),
                ]);

            TrainingSession::query()
                ->whereKey($round->training_session_id)
                ->where('status', TrainingSession::STATUS_ROUND_PROCESSING)
                ->update([
                    'status' => TrainingSession::STATUS_TRAINING,
                    'feedback_error' => '本轮回应生成失败，请重新发送。',
                    'updated_at' => now(),
                ]);
        });

        Log::error('Training round generation job failed.', [
            'training_round_id' => $this->trainingRoundId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
