<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateTrainingReport;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StopTrainingSessionController extends Controller
{
    public function __invoke(Request $request, TrainingSession $trainingSession): RedirectResponse
    {
        abort_unless($request->cookie('training_visitor_id') === $trainingSession->visitor_id, 403);

        DB::transaction(function () use ($trainingSession): void {
            $lockedSession = TrainingSession::query()->lockForUpdate()->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_TRAINING, 422);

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
