<?php

namespace App\Actions\Training;

use App\Models\TrainingRound;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\DB;

class RecoverStaleTrainingSession
{
    public function __invoke(TrainingSession $trainingSession): TrainingSession
    {
        if (! in_array($trainingSession->status, TrainingSession::PROCESSING_STATUSES, true)) {
            return $trainingSession;
        }

        $processingTimeout = (int) config('training.processing_timeout');

        if ($trainingSession->updated_at?->isAfter(now()->subSeconds($processingTimeout))) {
            return $trainingSession;
        }

        DB::transaction(function () use ($trainingSession, $processingTimeout): void {
            $lockedSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($trainingSession->id);

            if (
                ! in_array($lockedSession->status, TrainingSession::PROCESSING_STATUSES, true)
                || $lockedSession->updated_at?->isAfter(now()->subSeconds($processingTimeout))
            ) {
                return;
            }

            if (in_array($lockedSession->status, [
                TrainingSession::STATUS_SAFETY_PROCESSING,
                TrainingSession::STATUS_ROUND_PROCESSING,
            ], true)) {
                $isSafetyProcessing = $lockedSession->status === TrainingSession::STATUS_SAFETY_PROCESSING;

                TrainingRound::query()
                    ->whereBelongsTo($lockedSession)
                    ->where('status', $isSafetyProcessing
                        ? TrainingRound::STATUS_SAFETY_PROCESSING
                        : TrainingRound::STATUS_PROCESSING)
                    ->update([
                        'status' => TrainingRound::STATUS_FAILED,
                        'error' => $isSafetyProcessing
                            ? '安全检查超时，请重新发送。'
                            : '本轮回应生成超时，请重新发送。',
                        'updated_at' => now(),
                    ]);

                $lockedSession->forceFill([
                    'status' => TrainingSession::STATUS_TRAINING,
                    'feedback_error' => $isSafetyProcessing
                        ? '安全检查超时，请重新发送。'
                        : '本轮回应生成超时，请重新发送。',
                ])->save();

                return;
            }

            $lockedSession->forceFill([
                'status' => TrainingSession::STATUS_FAILED,
                'feedback_error' => $lockedSession->status === TrainingSession::STATUS_GENERATING_GOALS
                    ? '沟通目标生成超时，请重试。'
                    : '训练报告生成超时，请重试。',
            ])->save();
        });

        return $trainingSession->refresh();
    }
}
