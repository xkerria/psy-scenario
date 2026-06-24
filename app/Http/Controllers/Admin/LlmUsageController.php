<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexLlmUsageRequest;
use App\LlmOperation;
use App\Models\LlmBudgetAlert;
use App\Models\LlmUsageLedger;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class LlmUsageController extends Controller
{
    public function index(IndexLlmUsageRequest $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('admin/llm-usage/Index', [
            'filters' => $filters,
            'summary' => $this->summary($filters),
            'daily' => $this->daily($filters),
            'users' => $this->users($filters),
            'models' => $this->models($filters),
            'operations' => $this->operations($filters),
            'alerts' => $this->alerts(),
            'recentCalls' => $this->recentCalls($filters),
            'options' => $this->options(),
        ]);
    }

    /**
     * @return array{start_date: string, end_date: string, user_id: string, provider: string, model: string, operation: string, status: string}
     */
    private function filters(IndexLlmUsageRequest $request): array
    {
        $validated = $request->validated();

        return [
            'start_date' => $validated['start_date'] ?? now()->subDays(13)->toDateString(),
            'end_date' => $validated['end_date'] ?? now()->toDateString(),
            'user_id' => $validated['user_id'] ?? '',
            'provider' => $validated['provider'] ?? '',
            'model' => $validated['model'] ?? '',
            'operation' => $validated['operation'] ?? '',
            'status' => $validated['status'] ?? '',
        ];
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        return LlmUsageLedger::query()
            ->whereDate('llm_usage_ledgers.created_at', '>=', $filters['start_date'])
            ->whereDate('llm_usage_ledgers.created_at', '<=', $filters['end_date'])
            ->when($filters['user_id'] !== '', fn (Builder $query): Builder => $query->where('llm_usage_ledgers.user_id', $filters['user_id']))
            ->when($filters['provider'] !== '', fn (Builder $query): Builder => $query->where('llm_usage_ledgers.provider', $filters['provider']))
            ->when($filters['model'] !== '', fn (Builder $query): Builder => $query->where('llm_usage_ledgers.model', $filters['model']))
            ->when($filters['operation'] !== '', fn (Builder $query): Builder => $query->where('llm_usage_ledgers.operation', $filters['operation']))
            ->when($filters['status'] !== '', fn (Builder $query): Builder => $query->where('llm_usage_ledgers.status', $filters['status']));
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, int|float>
     */
    private function summary(array $filters): array
    {
        $query = $this->baseQuery($filters);

        return [
            'calls' => (int) (clone $query)->count(),
            'tokens' => (int) (clone $query)->sum('charged_tokens'),
            'cost' => round((float) (clone $query)->sum('estimated_cost'), 6),
            'succeeded' => (int) (clone $query)->where('status', LlmUsageLedger::STATUS_SUCCEEDED)->count(),
            'failed' => (int) (clone $query)->where('status', LlmUsageLedger::STATUS_FAILED)->count(),
            'retrying' => (int) (clone $query)->where('status', LlmUsageLedger::STATUS_RETRYING)->count(),
            'fallback' => (int) (clone $query)->where('status', LlmUsageLedger::STATUS_FALLBACK)->count(),
        ];
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<array{date: string, calls: int, tokens: int, cost: float, failed: int, fallback: int}>
     */
    private function daily(array $filters): array
    {
        return $this->baseQuery($filters)
            ->selectRaw('DATE(created_at) as date')
            ->selectRaw('COUNT(*) as calls')
            ->selectRaw('COALESCE(SUM(charged_tokens), 0) as tokens')
            ->selectRaw('COALESCE(SUM(estimated_cost), 0) as cost')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as failed', [LlmUsageLedger::STATUS_FAILED])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as fallback', [LlmUsageLedger::STATUS_FALLBACK])
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn (object $row): array => [
                'date' => (string) $row->date,
                'calls' => (int) $row->calls,
                'tokens' => (int) $row->tokens,
                'cost' => round((float) $row->cost, 6),
                'failed' => (int) $row->failed,
                'fallback' => (int) $row->fallback,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<array{user_id: string|null, name: string, email: string|null, calls: int, tokens: int, cost: float, failed: int, fallback: int}>
     */
    private function users(array $filters): array
    {
        return $this->baseQuery($filters)
            ->leftJoin('users', 'llm_usage_ledgers.user_id', '=', 'users.id')
            ->select('llm_usage_ledgers.user_id')
            ->selectRaw("COALESCE(users.name, '未归属') as name")
            ->selectRaw('users.email as email')
            ->selectRaw('COUNT(*) as calls')
            ->selectRaw('COALESCE(SUM(llm_usage_ledgers.charged_tokens), 0) as tokens')
            ->selectRaw('COALESCE(SUM(llm_usage_ledgers.estimated_cost), 0) as cost')
            ->selectRaw('SUM(CASE WHEN llm_usage_ledgers.status = ? THEN 1 ELSE 0 END) as failed', [LlmUsageLedger::STATUS_FAILED])
            ->selectRaw('SUM(CASE WHEN llm_usage_ledgers.status = ? THEN 1 ELSE 0 END) as fallback', [LlmUsageLedger::STATUS_FALLBACK])
            ->groupBy('llm_usage_ledgers.user_id', 'users.name', 'users.email')
            ->orderByDesc('tokens')
            ->limit(10)
            ->get()
            ->map(fn (object $row): array => [
                'user_id' => $row->user_id,
                'name' => (string) $row->name,
                'email' => $row->email,
                'calls' => (int) $row->calls,
                'tokens' => (int) $row->tokens,
                'cost' => round((float) $row->cost, 6),
                'failed' => (int) $row->failed,
                'fallback' => (int) $row->fallback,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<array{provider: string, model: string, calls: int, tokens: int, cost: float, failed: int, fallback: int}>
     */
    private function models(array $filters): array
    {
        return $this->baseQuery($filters)
            ->select(['provider', 'model'])
            ->selectRaw('COUNT(*) as calls')
            ->selectRaw('COALESCE(SUM(charged_tokens), 0) as tokens')
            ->selectRaw('COALESCE(SUM(estimated_cost), 0) as cost')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as failed', [LlmUsageLedger::STATUS_FAILED])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as fallback', [LlmUsageLedger::STATUS_FALLBACK])
            ->groupBy('provider', 'model')
            ->orderByDesc('tokens')
            ->limit(10)
            ->get()
            ->map(fn (object $row): array => [
                'provider' => (string) $row->provider,
                'model' => (string) $row->model,
                'calls' => (int) $row->calls,
                'tokens' => (int) $row->tokens,
                'cost' => round((float) $row->cost, 6),
                'failed' => (int) $row->failed,
                'fallback' => (int) $row->fallback,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<array{operation: string, label: string, calls: int, tokens: int, cost: float, failed: int, fallback: int}>
     */
    private function operations(array $filters): array
    {
        return $this->baseQuery($filters)
            ->select('operation')
            ->selectRaw('COUNT(*) as calls')
            ->selectRaw('COALESCE(SUM(charged_tokens), 0) as tokens')
            ->selectRaw('COALESCE(SUM(estimated_cost), 0) as cost')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as failed', [LlmUsageLedger::STATUS_FAILED])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as fallback', [LlmUsageLedger::STATUS_FALLBACK])
            ->groupBy('operation')
            ->orderByDesc('tokens')
            ->get()
            ->map(fn (object $row): array => [
                'operation' => (string) $row->operation,
                'label' => $this->operationLabel((string) $row->operation),
                'calls' => (int) $row->calls,
                'tokens' => (int) $row->tokens,
                'cost' => round((float) $row->cost, 6),
                'failed' => (int) $row->failed,
                'fallback' => (int) $row->fallback,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{scope: string, period_start: string, threshold_percent: int, budget_tokens: int, used_tokens: int, estimated_cost: string, triggered_at: string|null}>
     */
    private function alerts(): array
    {
        return LlmBudgetAlert::query()
            ->latest('triggered_at')
            ->limit(10)
            ->get()
            ->map(fn (LlmBudgetAlert $alert): array => [
                'scope' => $alert->scope,
                'period_start' => $alert->period_start->toDateString(),
                'threshold_percent' => $alert->threshold_percent,
                'budget_tokens' => $alert->budget_tokens,
                'used_tokens' => $alert->used_tokens,
                'estimated_cost' => $alert->estimated_cost,
                'triggered_at' => $alert->triggered_at?->toISOString(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<array<string, mixed>>
     */
    private function recentCalls(array $filters): array
    {
        return $this->baseQuery($filters)
            ->with('user:id,name,email')
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (LlmUsageLedger $ledger): array => [
                'id' => $ledger->id,
                'user' => $ledger->user === null
                    ? null
                    : [
                        'id' => $ledger->user->id,
                        'name' => $ledger->user->name,
                        'email' => $ledger->user->email,
                    ],
                'training_session_id' => $ledger->training_session_id,
                'training_round_id' => $ledger->training_round_id,
                'operation' => $ledger->operation,
                'operation_label' => $this->operationLabel($ledger->operation),
                'provider' => $ledger->provider,
                'model' => $ledger->model,
                'status' => $ledger->status,
                'attempt' => $ledger->attempt,
                'charged_tokens' => $ledger->charged_tokens,
                'estimated_cost' => $ledger->estimated_cost,
                'duration_ms' => $ledger->duration_ms,
                'error_type' => $ledger->error_type,
                'http_status' => $ledger->http_status,
                'fallback_type' => $ledger->fallback_type,
                'created_at' => $ledger->created_at?->toISOString(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'providers' => LlmUsageLedger::query()
                ->select('provider')
                ->distinct()
                ->orderBy('provider')
                ->pluck('provider')
                ->values(),
            'models' => LlmUsageLedger::query()
                ->select('model')
                ->distinct()
                ->orderBy('model')
                ->pluck('model')
                ->values(),
            'operations' => collect(LlmOperation::cases())
                ->map(fn (LlmOperation $operation): array => [
                    'value' => $operation->value,
                    'label' => $operation->label(),
                ])
                ->values(),
            'statuses' => [
                ['value' => LlmUsageLedger::STATUS_RESERVED, 'label' => '已预留'],
                ['value' => LlmUsageLedger::STATUS_SUCCEEDED, 'label' => '成功'],
                ['value' => LlmUsageLedger::STATUS_FAILED, 'label' => '失败'],
                ['value' => LlmUsageLedger::STATUS_RETRYING, 'label' => '重试中'],
                ['value' => LlmUsageLedger::STATUS_FALLBACK, 'label' => '已兜底'],
                ['value' => LlmUsageLedger::STATUS_RELEASED, 'label' => '已释放'],
            ],
            'users' => User::query()
                ->whereHas('llmUsageLedgers')
                ->select(['id', 'name', 'email'])
                ->orderBy('name')
                ->limit(100)
                ->get(),
        ];
    }

    private function operationLabel(string $operation): string
    {
        $case = LlmOperation::tryFrom($operation);

        return $case?->label() ?? $operation;
    }
}
