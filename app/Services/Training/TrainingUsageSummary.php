<?php

namespace App\Services\Training;

use App\Models\LlmUsageLedger;
use App\Models\TrainingSession;
use App\Models\TrainingSetting;
use App\Models\User;

class TrainingUsageSummary
{
    /**
     * @return array{
     *     is_exempt: bool,
     *     llm_mode: string,
     *     can_start: bool,
     *     block_reason: string|null,
     *     sessions: array{
     *         hourly: array{used: int, limit: int, remaining: int},
     *         daily: array{used: int, limit: int, remaining: int},
     *         monthly: array{used: int, limit: int, remaining: int},
     *         processing: array{used: int, limit: int, remaining: int}
     *     },
     *     tokens: array{
     *         daily: array{used: int, limit: int, remaining: int},
     *         monthly: array{used: int, limit: int, remaining: int}
     *     }
     * }
     */
    public function forUser(User $user): array
    {
        $setting = TrainingSetting::current();
        $hourlySessions = $this->sessionCountSince($user, now()->startOfHour());
        $dailySessions = $this->sessionCountSince($user, today());
        $monthlySessions = $this->sessionCountSince($user, now()->startOfMonth());
        $processingSessions = TrainingSession::query()
            ->whereBelongsTo($user)
            ->whereIn('status', TrainingSession::PROCESSING_STATUSES)
            ->count();
        $dailyTokens = $this->tokenUsageSince($user, today());
        $monthlyTokens = $this->tokenUsageSince($user, now()->startOfMonth());
        $isExempt = $user->isAdministrator();

        $sessions = [
            'hourly' => $this->limitSnapshot($hourlySessions, $setting->user_session_hourly_limit),
            'daily' => $this->limitSnapshot($dailySessions, $setting->user_session_daily_limit),
            'monthly' => $this->limitSnapshot($monthlySessions, $setting->user_session_monthly_limit),
            'processing' => $this->limitSnapshot(
                $processingSessions,
                $setting->max_processing_sessions_per_user,
            ),
        ];
        $tokens = [
            'daily' => $this->limitSnapshot($dailyTokens, $setting->user_daily_token_limit),
            'monthly' => $this->limitSnapshot($monthlyTokens, $setting->user_monthly_token_limit),
        ];
        $blockReason = $isExempt ? null : $this->blockReason($sessions, $tokens);

        return [
            'is_exempt' => $isExempt,
            'llm_mode' => $setting->llm_mode,
            'can_start' => $blockReason === null,
            'block_reason' => $blockReason,
            'sessions' => $sessions,
            'tokens' => $tokens,
        ];
    }

    private function sessionCountSince(User $user, \DateTimeInterface $periodStart): int
    {
        return TrainingSession::query()
            ->whereBelongsTo($user)
            ->where('created_at', '>=', $periodStart)
            ->count();
    }

    private function tokenUsageSince(User $user, \DateTimeInterface $periodStart): int
    {
        return (int) LlmUsageLedger::query()
            ->whereBelongsTo($user)
            ->where('created_at', '>=', $periodStart)
            ->sum('charged_tokens');
    }

    /**
     * @return array{used: int, limit: int, remaining: int}
     */
    private function limitSnapshot(int $used, int $limit): array
    {
        return [
            'used' => $used,
            'limit' => $limit,
            'remaining' => max(0, $limit - $used),
        ];
    }

    /**
     * @param  array<string, array{used: int, limit: int, remaining: int}>  $sessions
     * @param  array<string, array{used: int, limit: int, remaining: int}>  $tokens
     */
    private function blockReason(array $sessions, array $tokens): ?string
    {
        if ($sessions['processing']['remaining'] === 0) {
            return '当前处理中训练已达到上限，请等待已有任务完成。';
        }

        foreach (['hourly' => '本小时', 'daily' => '今日', 'monthly' => '本月'] as $period => $label) {
            if ($sessions[$period]['remaining'] === 0) {
                return "{$label}训练次数已用完。";
            }
        }

        foreach (['daily' => '今日', 'monthly' => '本月'] as $period => $label) {
            if ($tokens[$period]['remaining'] === 0) {
                return "{$label} Token 额度已用完。";
            }
        }

        return null;
    }
}
