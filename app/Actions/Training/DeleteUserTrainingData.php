<?php

namespace App\Actions\Training;

use App\Models\LlmUsageLedger;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteUserTrainingData
{
    public function __invoke(User $user): int
    {
        return DB::transaction(function () use ($user): int {
            $sessionIds = TrainingSession::query()
                ->whereBelongsTo($user)
                ->pluck('id');

            if ($sessionIds->isEmpty()) {
                return 0;
            }

            $roundIds = TrainingRound::query()
                ->whereIn('training_session_id', $sessionIds)
                ->pluck('id');

            LlmUsageLedger::query()
                ->where('user_id', $user->id)
                ->where(function ($query) use ($sessionIds, $roundIds): void {
                    $query->whereIn('training_session_id', $sessionIds);

                    if ($roundIds->isNotEmpty()) {
                        $query->orWhereIn('training_round_id', $roundIds);
                    }
                })
                ->update([
                    'user_id' => null,
                    'training_session_id' => null,
                    'training_round_id' => null,
                ]);

            return TrainingSession::query()
                ->whereKey($sessionIds)
                ->delete();
        });
    }
}
