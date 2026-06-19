<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\SelectTrainingGoalRequest;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TrainingSessionGoalController extends Controller
{
    public function __invoke(
        SelectTrainingGoalRequest $request,
        TrainingSession $trainingSession,
    ): RedirectResponse {
        $this->authorizeVisitor($request, $trainingSession);

        DB::transaction(function () use ($request, $trainingSession): void {
            $lockedSession = TrainingSession::query()->lockForUpdate()->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_SELECTING_GOAL, 422);

            $goal = $request->validated('goal');
            $goalOption = collect($lockedSession->goal_options)->firstWhere('value', $goal);
            abort_unless(is_array($goalOption), 422);

            $lockedSession->forceFill([
                'goal' => $goal,
                'status' => TrainingSession::STATUS_TRAINING,
                'opening_message' => sprintf(
                    '我们将练习“%s”。我会扮演情境中的室友，每轮先以室友身份回应，再以教练身份给出评分和改进提示。请用你真实可能说出口的第一句话开始。',
                    $goalOption['label'],
                ),
                'feedback_error' => null,
            ])->save();
        });

        return to_route('training.sessions.show', $trainingSession);
    }

    private function authorizeVisitor(SelectTrainingGoalRequest $request, TrainingSession $trainingSession): void
    {
        abort_unless($request->cookie('training_visitor_id') === $trainingSession->visitor_id, 403);
    }
}
