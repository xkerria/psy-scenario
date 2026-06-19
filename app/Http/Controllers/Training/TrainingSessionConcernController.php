<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\SelectTrainingConcernRequest;
use App\Jobs\GenerateTrainingGoals;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TrainingSessionConcernController extends Controller
{
    public function __invoke(
        SelectTrainingConcernRequest $request,
        TrainingSession $trainingSession,
    ): RedirectResponse {
        $this->authorizeVisitor($request, $trainingSession);

        DB::transaction(function () use ($request, $trainingSession): void {
            $lockedSession = TrainingSession::query()->lockForUpdate()->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_SELECTING_CONCERN, 422);

            $lockedSession->forceFill([
                'concern' => $request->validated('concern'),
                'status' => TrainingSession::STATUS_GENERATING_GOALS,
                'feedback_error' => null,
            ])->save();

            GenerateTrainingGoals::dispatch($lockedSession->id)->afterCommit();
        });

        return to_route('training.sessions.show', $trainingSession);
    }

    private function authorizeVisitor(SelectTrainingConcernRequest $request, TrainingSession $trainingSession): void
    {
        abort_unless($request->cookie('training_visitor_id') === $trainingSession->visitor_id, 403);
    }
}
