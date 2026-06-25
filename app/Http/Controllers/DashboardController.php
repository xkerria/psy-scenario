<?php

namespace App\Http\Controllers;

use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSession;
use App\Models\TrainingSetting;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $total = TrainingSession::query()->count();
        $completed = TrainingSession::query()
            ->where('status', TrainingSession::STATUS_COMPLETED)
            ->count();
        $activeProvider = LlmProvider::query()
            ->where('is_default', true)
            ->where('is_enabled', true)
            ->first();
        $trainingSetting = TrainingSetting::current();
        $dailyTokenUsage = (int) LlmUsageLedger::query()
            ->where('created_at', '>=', today())
            ->sum('charged_tokens');
        $monthlyTokenUsage = (int) LlmUsageLedger::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('charged_tokens');

        return Inertia::render('Dashboard', [
            'stats' => [
                'total' => $total,
                'today' => TrainingSession::query()->whereDate('created_at', today())->count(),
                'processing' => TrainingSession::query()->whereIn('status', TrainingSession::PROCESSING_STATUSES)->count(),
                'completed' => $completed,
                'completion_rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                'safety_hold' => TrainingSession::query()->where('status', TrainingSession::STATUS_SAFETY_HOLD)->count(),
            ],
            'activeProvider' => $activeProvider === null
                ? null
                : [
                    'name' => $activeProvider->name,
                    'model' => $activeProvider->default_model,
                    'configured' => $activeProvider->hasApiKey(),
                ],
            'llmBudget' => [
                'mode' => $trainingSetting->llm_mode,
                'daily' => $this->budgetSnapshot(
                    $dailyTokenUsage,
                    $trainingSetting->site_daily_token_budget,
                ),
                'monthly' => $this->budgetSnapshot(
                    $monthlyTokenUsage,
                    $trainingSetting->site_monthly_token_budget,
                ),
                'reserved_count' => LlmUsageLedger::query()
                    ->where('status', LlmUsageLedger::STATUS_RESERVED)
                    ->count(),
                'failed_count' => LlmUsageLedger::query()
                    ->where('status', LlmUsageLedger::STATUS_FAILED)
                    ->where('created_at', '>=', now()->startOfMonth())
                    ->count(),
            ],
            'recentSessions' => TrainingSession::query()
                ->select(['id', 'training_scenario_id', 'status', 'feedback_provider', 'created_at'])
                ->with('scenario:id,title')
                ->latest()
                ->limit(6)
                ->get()
                ->map(fn (TrainingSession $session): array => [
                    'id' => $session->id,
                    'scenario' => $session->scenario->title,
                    'status' => $session->status,
                    'provider' => $session->feedback_provider,
                    'created_at' => $session->created_at?->toISOString(),
                ]),
        ]);
    }

    /**
     * @return array{used_tokens: int, limit_tokens: int, usage_percent: int, exhausted: bool}
     */
    private function budgetSnapshot(int $usedTokens, int $limitTokens): array
    {
        return [
            'used_tokens' => $usedTokens,
            'limit_tokens' => $limitTokens,
            'usage_percent' => $limitTokens > 0
                ? min(100, (int) round(($usedTokens / $limitTokens) * 100))
                : 0,
            'exhausted' => $limitTokens > 0 && $usedTokens >= $limitTokens,
        ];
    }
}
