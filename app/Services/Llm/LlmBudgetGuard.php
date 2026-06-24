<?php

namespace App\Services\Llm;

use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmUsageContext;
use App\Exceptions\LlmBudgetExceededException;
use App\Exceptions\LlmRealRequestsDisabledException;
use App\Exceptions\LlmRequestFailedException;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class LlmBudgetGuard
{
    public function __construct(
        private readonly LlmBudgetAlertRecorder $budgetAlertRecorder,
    ) {}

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
                $status = $context->attempt > 1
                    && $existingReservation->status !== LlmUsageLedger::STATUS_SUCCEEDED
                        ? LlmUsageLedger::STATUS_RETRYING
                        : $existingReservation->status;

                $existingReservation->forceFill([
                    'llm_provider_id' => $provider->id,
                    'provider' => $provider->provider,
                    'model' => (string) $provider->default_model,
                    'attempt' => max($existingReservation->attempt ?? 1, $context->attempt),
                    'status' => $status,
                    ...$this->pricingSnapshot($provider),
                ])->save();
                $this->budgetAlertRecorder->recordReachedThresholds();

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

            $ledger = LlmUsageLedger::query()->create([
                'llm_provider_id' => $provider->id,
                'user_id' => $context->userId,
                'training_session_id' => $context->trainingSessionId,
                'training_round_id' => $context->trainingRoundId,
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
                'attempt' => max(1, $context->attempt),
                'estimated_cost' => $this->estimatedCost($provider, null, null, $estimatedTokens),
                ...$this->pricingSnapshot($provider),
            ]);
            $this->budgetAlertRecorder->recordReachedThresholds();

            return $ledger;
        });
    }

    public function succeed(
        LlmUsageLedger $ledger,
        ?int $inputTokens,
        ?int $outputTokens,
        ?int $durationMs = null,
    ): void {
        $actualTokens = ($inputTokens ?? 0) + ($outputTokens ?? 0);

        $ledger->forceFill([
            'status' => LlmUsageLedger::STATUS_SUCCEEDED,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'charged_tokens' => $actualTokens > 0 ? $actualTokens : $ledger->estimated_tokens,
            'duration_ms' => $durationMs,
            'estimated_cost' => $this->estimatedCostForLedger(
                $ledger,
                $inputTokens,
                $outputTokens,
                $actualTokens > 0 ? $actualTokens : $ledger->estimated_tokens,
            ),
        ])->save();
        $this->budgetAlertRecorder->recordReachedThresholds();
    }

    public function fail(LlmUsageLedger $ledger, ?int $durationMs = null, ?\Throwable $exception = null): void
    {
        $ledger->forceFill([
            'status' => LlmUsageLedger::STATUS_FAILED,
            'duration_ms' => $durationMs,
            'error_type' => $exception !== null ? $exception::class : null,
            'http_status' => $exception instanceof LlmRequestFailedException
                ? $exception->status
                : null,
        ])->save();
        $this->budgetAlertRecorder->recordReachedThresholds();
    }

    public function fallback(
        LlmUsageContext $context,
        string $fallbackType,
        ?string $reason = null,
    ): void {
        if ($context->reservationKey === null) {
            return;
        }

        LlmUsageLedger::query()
            ->where('reservation_key', $context->reservationKey)
            ->update([
                'status' => LlmUsageLedger::STATUS_FALLBACK,
                'fallback_type' => $fallbackType,
                'fallback_reason' => $reason,
                'updated_at' => now(),
            ]);
        $this->budgetAlertRecorder->recordReachedThresholds();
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

    /**
     * @return array{input_token_price_per_million: string|null, output_token_price_per_million: string|null, pricing_currency: string}
     */
    private function pricingSnapshot(LlmProvider $provider): array
    {
        return [
            'input_token_price_per_million' => $provider->input_token_price_per_million,
            'output_token_price_per_million' => $provider->output_token_price_per_million,
            'pricing_currency' => $provider->pricing_currency ?: 'USD',
        ];
    }

    private function estimatedCost(
        LlmProvider $provider,
        ?int $inputTokens,
        ?int $outputTokens,
        int $fallbackTokens,
    ): float {
        $inputPrice = (float) ($provider->input_token_price_per_million ?? 0);
        $outputPrice = (float) ($provider->output_token_price_per_million ?? 0);

        if ($inputTokens !== null || $outputTokens !== null) {
            return round(
                (($inputTokens ?? 0) * $inputPrice + ($outputTokens ?? 0) * $outputPrice) / 1_000_000,
                6,
            );
        }

        return round(($fallbackTokens * max($inputPrice, $outputPrice)) / 1_000_000, 6);
    }

    private function estimatedCostForLedger(
        LlmUsageLedger $ledger,
        ?int $inputTokens,
        ?int $outputTokens,
        int $fallbackTokens,
    ): float {
        $inputPrice = (float) ($ledger->input_token_price_per_million ?? 0);
        $outputPrice = (float) ($ledger->output_token_price_per_million ?? 0);

        if ($inputTokens !== null || $outputTokens !== null) {
            return round(
                (($inputTokens ?? 0) * $inputPrice + ($outputTokens ?? 0) * $outputPrice) / 1_000_000,
                6,
            );
        }

        return round(($fallbackTokens * max($inputPrice, $outputPrice)) / 1_000_000, 6);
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
