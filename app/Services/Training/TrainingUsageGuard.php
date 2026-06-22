<?php

namespace App\Services\Training;

use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class TrainingUsageGuard
{
    public function ensureCanCreateSession(User $user): void
    {
        if ($user->isAdministrator()) {
            return;
        }

        $dailyLimit = (int) config('training.daily_session_limit');

        if ($dailyLimit <= 0) {
            return;
        }

        $sessionsToday = TrainingSession::query()
            ->whereBelongsTo($user)
            ->whereDate('created_at', today())
            ->count();

        if ($sessionsToday >= $dailyLimit) {
            throw ValidationException::withMessages([
                'scenario_id' => "今日训练额度已用完，每个账号每天最多创建 {$dailyLimit} 次训练。",
            ]);
        }
    }
}
