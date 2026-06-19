<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateTrainingGoals;
use App\Jobs\GenerateTrainingReport;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RetryTrainingSessionController extends Controller
{
    public function __invoke(Request $request, TrainingSession $trainingSession): RedirectResponse
    {
        abort_unless($request->cookie('training_visitor_id') === $trainingSession->visitor_id, 403);

        DB::transaction(function () use ($trainingSession): void {
            $lockedSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_FAILED, 422);

            if (
                $lockedSession->concern !== null
                && $lockedSession->goal_options === null
                && $lockedSession->goal === null
            ) {
                $lockedSession->forceFill([
                    'status' => TrainingSession::STATUS_GENERATING_GOALS,
                    'feedback_error' => null,
                ])->save();

                GenerateTrainingGoals::dispatch($lockedSession->id)->afterCommit();

                return;
            }

            if ($lockedSession->end_reason !== null && $lockedSession->report === null) {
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
