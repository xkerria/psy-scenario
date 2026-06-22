<?php

namespace App\Services\Llm;

use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmUsageContext;
use App\Exceptions\LlmBudgetExceededException;
use App\Exceptions\LlmRealRequestsDisabledException;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class LlmBudgetGuard
{
    public function reserve(
        LlmProvider $provider,
        LlmChatRequest $request,
        ?LlmUsageContext $context = null,
    ): LlmUsageLedger {
        $context ??= new LlmUsageContext;
        $estimatedTokens = $this->estimateTokens($request);

        return $this->reserveEstimated($provider, $estimatedTokens, $context, $request->promptVersion);
    }

    public function reserveEstimated(
        LlmProvider $provider,
        int $estimatedTokens,
        LlmUsageContext $context,
        string $promptVersion = '',
    ): LlmUsageLedger {
        $lockKey = 'llm-budget:'.now()->format('Y-m-d-H');

        return Cache::lock($lockKey, 10)->block(5, function () use (
            $provider,
            $context,
            $estimatedTokens,
            $promptVersion,
        ): LlmUsageLedger {
            $setting = TrainingSetting::current();
            $existingReservation = $context->reservationKey !== null
                ? LlmUsageLedger::query()
                    ->where('reservation_key', $context->reservationKey)
                    ->first()
                : null;

            if ($setting->llm_mode !== TrainingSetting::LLM_MODE_LIVE) {
                if (
                    $existingReservation !== null
                    && $existingReservation->status === LlmUsageLedger::STATUS_RESERVED
                ) {
                    $this->release($existingReservation);
                }

                throw new LlmRealRequestsDisabledException('管理员已暂停真实 LLM 调用，系统当前使用 Fake 模式。');
            }

            if ($existingReservation !== null) {
                if ($existingReservation->status === LlmUsageLedger::STATUS_RESERVED) {
                    $existingReservation->forceFill([
                        'provider' => $provider->provider,
                        'model' => (string) $provider->default_model,
                    ])->save();
                }

                return $existingReservation;
            }

            $this->ensureWithinBudget(
                '全站今日',
                $setting->site_daily_token_budget,
                today(),
                $estimatedTokens,
            );
            $this->ensureWithinBudget(
                '全站本月',
                $setting->site_monthly_token_budget,
                now()->startOfMonth(),
                $estimatedTokens,
            );

            if ($context->userId !== null && ! $this->isAdministrator($context->userId)) {
                $this->ensureWithinBudget(
                    '用户今日',
                    $setting->user_daily_token_limit,
                    today(),
                    $estimatedTokens,
                    $context->userId,
                );
                $this->ensureWithinBudget(
                    '用户本月',
                    $setting->user_monthly_token_limit,
                    now()->startOfMonth(),
                    $estimatedTokens,
                    $context->userId,
                );
            }

            return LlmUsageLedger::query()->create([
                'user_id' => $context->userId,
                'training_session_id' => $context->trainingSessionId,
                'operation' => $context->operation,
                'reservation_key' => $context->reservationKey,
                'ip_address_hash' => $context->ipAddressHash(),
                'provider' => $provider->provider,
                'model' => (string) $provider->default_model,
                'prompt_version' => $promptVersion !== '' ? $promptVersion : null,
                'status' => LlmUsageLedger::STATUS_RESERVED,
                'estimated_tokens' => $estimatedTokens,
                'reserved_tokens' => $estimatedTokens,
                'charged_tokens' => $estimatedTokens,
            ]);
        });
    }

    public function succeed(
        LlmUsageLedger $ledger,
        ?int $inputTokens,
        ?int $outputTokens,
    ): void {
        $actualTokens = ($inputTokens ?? 0) + ($outputTokens ?? 0);

        $ledger->forceFill([
            'status' => LlmUsageLedger::STATUS_SUCCEEDED,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'charged_tokens' => $actualTokens > 0 ? $actualTokens : $ledger->estimated_tokens,
        ])->save();
    }

    public function fail(LlmUsageLedger $ledger): void
    {
        $ledger->forceFill([
            'status' => LlmUsageLedger::STATUS_FAILED,
        ])->save();
    }

    public function release(LlmUsageLedger $ledger): void
    {
        $ledger->forceFill([
            'status' => LlmUsageLedger::STATUS_RELEASED,
            'charged_tokens' => 0,
        ])->save();
    }

    private function estimateTokens(LlmChatRequest $request): int
    {
        $promptCharacters = mb_strlen($request->systemPrompt) + mb_strlen($request->userPrompt);

        return max(1, (int) ceil($promptCharacters / 4) + $request->maxTokens);
    }

    private function ensureWithinBudget(
        string $label,
        int $budget,
        \DateTimeInterface $periodStart,
        int $estimatedTokens,
        ?string $userId = null,
    ): void {
        if ($budget <= 0) {
            return;
        }

        $query = LlmUsageLedger::query()
            ->where('created_at', '>=', $periodStart);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $usedTokens = (int) $query->sum('charged_tokens');

        if ($usedTokens + $estimatedTokens > $budget) {
            throw new LlmBudgetExceededException("{$label} Token 额度不足。");
        }
    }

    private function isAdministrator(string $userId): bool
    {
        return User::query()
            ->whereKey($userId)
            ->where('is_admin', true)
            ->exists();
    }
}
