<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\StoreTrainingRoundRequest;
use App\Jobs\GenerateTrainingRound;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Services\Training\TrainingSafetyClassifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TrainingRoundController extends Controller
{
    public function store(
        StoreTrainingRoundRequest $request,
        TrainingSession $trainingSession,
        TrainingSafetyClassifier $safetyClassifier,
    ): RedirectResponse {
        $this->authorizeVisitor($request, $trainingSession);
        $message = $request->validated('message');

        DB::transaction(function () use ($trainingSession, $message, $safetyClassifier): void {
            $lockedSession = TrainingSession::query()->lockForUpdate()->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_TRAINING, 422);
            abort_if($lockedSession->hasReachedRoundLimit(), 422, '本次训练已达到最大轮次。');

            $safetyLevel = $safetyClassifier->classify($message);

            if ($safetyLevel === TrainingSafetyClassifier::LEVEL_URGENT) {
                $lockedSession->forceFill([
                    'status' => TrainingSession::STATUS_SAFETY_HOLD,
                    'safety_level' => $safetyLevel,
                    'end_reason' => TrainingSession::END_REASON_SAFETY_HOLD,
                ])->save();

                TrainingRound::query()->create([
                    'training_session_id' => $lockedSession->id,
                    'round_number' => $lockedSession->completed_rounds + 1,
                    'status' => TrainingRound::STATUS_SAFETY_HOLD,
                    'user_message' => $message,
                ]);

                return;
            }

            if ($safetyLevel === TrainingSafetyClassifier::LEVEL_FLAGGED) {
                $lockedSession->forceFill([
                    'safety_level' => $safetyLevel,
                ])->save();
            }

            $roundNumber = $lockedSession->completed_rounds + 1;
            $round = TrainingRound::query()
                ->whereBelongsTo($lockedSession)
                ->where('round_number', $roundNumber)
                ->first();

            if ($round === null) {
                $round = TrainingRound::query()->create([
                    'training_session_id' => $lockedSession->id,
                    'round_number' => $roundNumber,
                    'status' => TrainingRound::STATUS_PROCESSING,
                    'user_message' => $message,
                ]);
            } else {
                abort_unless($round->status === TrainingRound::STATUS_FAILED, 422);

                $round->forceFill([
                    'status' => TrainingRound::STATUS_PROCESSING,
                    'user_message' => $message,
                    'roleplay_response' => null,
                    'coach_feedback' => null,
                    'feedback_provider' => null,
                    'feedback_model' => null,
                    'prompt_version' => null,
                    'error' => null,
                    'generated_at' => null,
                ])->save();
            }

            if ($lockedSession->original_response === null) {
                $lockedSession->original_response = $message;
            }

            $lockedSession->forceFill([
                'status' => TrainingSession::STATUS_ROUND_PROCESSING,
                'feedback_error' => null,
            ])->save();

            GenerateTrainingRound::dispatch($round->id)->afterCommit();
        });

        return to_route('training.sessions.show', $trainingSession);
    }

    private function authorizeVisitor(StoreTrainingRoundRequest $request, TrainingSession $trainingSession): void
    {
        abort_unless($request->cookie('training_visitor_id') === $trainingSession->visitor_id, 403);
    }
}
