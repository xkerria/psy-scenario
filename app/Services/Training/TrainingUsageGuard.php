<?php

namespace App\Services\Training;

use App\Models\TrainingSession;
use App\Models\TrainingSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TrainingUsageGuard
{
    public function ensureCanCreateSession(User $user, ?string $ipAddress = null): void
    {
        if ($user->isAdministrator()) {
            return;
        }

        Cache::lock("training-session-quota:{$user->id}", 10)->block(5, function () use ($user, $ipAddress): void {
            $setting = TrainingSetting::current();

            $this->ensureSessionCountWithinLimit(
                $user,
                $setting->user_session_hourly_limit,
                now()->startOfHour(),
                '本小时',
            );
            $this->ensureSessionCountWithinLimit(
                $user,
                $setting->user_session_daily_limit,
                today(),
                '今日',
            );
            $this->ensureSessionCountWithinLimit(
                $user,
                $setting->user_session_monthly_limit,
                now()->startOfMonth(),
                '本月',
            );

            $processingSessions = TrainingSession::query()
                ->whereBelongsTo($user)
                ->whereIn('status', TrainingSession::PROCESSING_STATUSES)
                ->count();

            if (
                $setting->max_processing_sessions_per_user > 0
                && $processingSessions >= $setting->max_processing_sessions_per_user
            ) {
                throw ValidationException::withMessages([
                    'scenario_id' => "当前处理中训练已达到上限（{$setting->max_processing_sessions_per_user} 个），请等待已有任务完成。",
                ]);
            }

            $this->consumeIpAttempt($ipAddress, $setting->ip_hourly_request_limit);
        });
    }

    private function ensureSessionCountWithinLimit(
        User $user,
        int $limit,
        \DateTimeInterface $periodStart,
        string $periodLabel,
    ): void {
        if ($limit <= 0) {
            return;
        }

        $sessionCount = TrainingSession::query()
            ->whereBelongsTo($user)
            ->where('created_at', '>=', $periodStart)
            ->count();

        if ($sessionCount >= $limit) {
            throw ValidationException::withMessages([
                'scenario_id' => "{$periodLabel}训练额度已用完，最多创建 {$limit} 次训练。",
            ]);
        }
    }

    private function consumeIpAttempt(?string $ipAddress, int $limit): void
    {
        if ($ipAddress === null || $limit <= 0) {
            return;
        }

        $key = 'training-ip:'.hash('sha256', $ipAddress);

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            throw ValidationException::withMessages([
                'scenario_id' => "当前网络请求过于频繁，请在 {$minutes} 分钟后重试。",
            ]);
        }

        RateLimiter::increment($key, decaySeconds: 3600);
    }
}
