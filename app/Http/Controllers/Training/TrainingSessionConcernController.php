<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\SelectTrainingConcernRequest;
use App\Jobs\GenerateTrainingGoals;
use App\LlmOperation;
use App\Models\TrainingSession;
use App\Services\Training\TrainingLlmUsageManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TrainingSessionConcernController extends Controller
{
    public function __invoke(
        SelectTrainingConcernRequest $request,
        TrainingSession $trainingSession,
        TrainingLlmUsageManager $usageManager,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $trainingSession, $usageManager): void {
            $lockedSession = TrainingSession::query()->lockForUpdate()->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_SELECTING_CONCERN, 422);

            $usageManager->reserveForUserAction(
                $lockedSession,
                LlmOperation::TrainingGoals,
                $lockedSession->id,
                $request->ip(),
            );

            $lockedSession->forceFill([
                'concern' => $request->validated('concern'),
                'status' => TrainingSession::STATUS_GENERATING_GOALS,
                'feedback_error' => null,
            ])->save();

            GenerateTrainingGoals::dispatch($lockedSession->id)->afterCommit();
        });

        return to_route('training.sessions.show', $trainingSession);
    }
}
