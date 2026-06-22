<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateTrainingGoals;
use App\Jobs\GenerateTrainingReport;
use App\LlmOperation;
use App\Models\TrainingSession;
use App\Services\Training\TrainingLlmUsageManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RetryTrainingSessionController extends Controller
{
    public function __invoke(
        Request $request,
        TrainingSession $trainingSession,
        TrainingLlmUsageManager $usageManager,
    ): RedirectResponse {
        Gate::authorize('update', $trainingSession);

        DB::transaction(function () use ($request, $trainingSession, $usageManager): void {
            $lockedSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_FAILED, 422);

            if (
                $lockedSession->concern !== null
                && $lockedSession->goal_options === null
                && $lockedSession->goal === null
            ) {
                $usageManager->reserveForUserAction(
                    $lockedSession,
                    LlmOperation::TrainingGoals,
                    $lockedSession->id,
                    $request->ip(),
                );

                $lockedSession->forceFill([
                    'status' => TrainingSession::STATUS_GENERATING_GOALS,
                    'feedback_error' => null,
                ])->save();

                GenerateTrainingGoals::dispatch($lockedSession->id)->afterCommit();

                return;
            }

            if ($lockedSession->end_reason !== null && $lockedSession->report === null) {
                $usageManager->reserveForUserAction(
                    $lockedSession,
                    LlmOperation::TrainingReport,
                    $lockedSession->id,
                    $request->ip(),
                );

                $lockedSession->forceFill([
                    'status' => TrainingSession::STATUS_REPORT_PROCESSING,
                    'feedback_error' => null,
                    'report_started_at' => now(),
                ])->save();

                GenerateTrainingReport::dispatch($lockedSession->id)->afterCommit();

                return;
            }

            abort(422, '当前训练无法重试。');
        });

        return to_route('training.sessions.show', $trainingSession);
    }
}
