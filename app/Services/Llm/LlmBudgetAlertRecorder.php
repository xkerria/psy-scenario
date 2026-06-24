<?php

namespace App\Services\Llm;

use App\Models\LlmBudgetAlert;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSetting;
use Carbon\CarbonInterface;

class LlmBudgetAlertRecorder
{
    /**
     * @var list<int>
     */
    private const THRESHOLDS = [50, 80, 100];

    public function recordReachedThresholds(): void
    {
        $setting = TrainingSetting::current();

        $this->recordForScope(
            LlmBudgetAlert::SCOPE_DAILY,
            today(),
            $setting->site_daily_token_budget,
        );

        $this->recordForScope(
            LlmBudgetAlert::SCOPE_MONTHLY,
            now()->startOfMonth(),
            $setting->site_monthly_token_budget,
        );
    }

    private function recordForScope(string $scope, CarbonInterface $periodStart, int $budgetTokens): void
    {
        if ($budgetTokens <= 0) {
            return;
        }

        $query = LlmUsageLedger::query()
            ->where('created_at', '>=', $periodStart);

        $usedTokens = (int) $query->sum('charged_tokens');

        if ($usedTokens <= 0) {
            return;
        }

        $estimatedCost = (float) (clone $query)->sum('estimated_cost');

        foreach (self::THRESHOLDS as $threshold) {
            if (($usedTokens * 100) < ($budgetTokens * $threshold)) {
                continue;
            }

            $exists = LlmBudgetAlert::query()
                ->where('scope', $scope)
                ->whereDate('period_start', $periodStart->toDateString())
                ->where('threshold_percent', $threshold)
                ->exists();

            if ($exists) {
                continue;
            }

            LlmBudgetAlert::query()->create([
                'scope' => $scope,
                'period_start' => $periodStart->toDateString(),
                'threshold_percent' => $threshold,
                'budget_tokens' => $budgetTokens,
                'used_tokens' => $usedTokens,
                'estimated_cost' => $estimatedCost,
                'triggered_at' => now(),
            ]);
        }
    }
}
