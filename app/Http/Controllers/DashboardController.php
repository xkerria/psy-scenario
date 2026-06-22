<?php

namespace App\Http\Controllers;

use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSession;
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
        $monthlyTokenUsage = (int) LlmUsageLedger::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('charged_tokens');
        $monthlyTokenBudget = (int) config('llm.monthly_token_budget');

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
                'used_tokens' => $monthlyTokenUsage,
                'limit_tokens' => $monthlyTokenBudget,
                'usage_percent' => $monthlyTokenBudget > 0
                    ? min(100, (int) round(($monthlyTokenUsage / $monthlyTokenBudget) * 100))
                    : 0,
                'exhausted' => $monthlyTokenBudget > 0 && $monthlyTokenUsage >= $monthlyTokenBudget,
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
}
