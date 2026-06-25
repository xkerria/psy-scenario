<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateTrainingReport;
use App\LlmOperation;
use App\Models\TrainingSession;
use App\Services\Training\TrainingLlmUsageManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StopTrainingSessionController extends Controller
{
    public function __invoke(
        Request $request,
        TrainingSession $trainingSession,
        TrainingLlmUsageManager $usageManager,
    ): RedirectResponse {
        Gate::authorize('update', $trainingSession);

        DB::transaction(function () use ($request, $trainingSession, $usageManager): void {
            $lockedSession = TrainingSession::query()->lockForUpdate()->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_TRAINING, 422);

            $usageManager->reserveForUserAction(
                $lockedSession,
                LlmOperation::TrainingReport,
                $lockedSession->id,
                $request->ip(),
            );

            $lockedSession->forceFill([
                'status' => TrainingSession::STATUS_REPORT_PROCESSING,
                'end_reason' => TrainingSession::END_REASON_USER_STOPPED,
                'report_started_at' => now(),
                'feedback_error' => null,
            ])->save();

            GenerateTrainingReport::dispatch($lockedSession->id)->afterCommit();
        });

        return to_route('training.sessions.show', $trainingSession);
    }
}
