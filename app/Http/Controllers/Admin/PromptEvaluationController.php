<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexPromptEvaluationRequest;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTestCase;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class PromptEvaluationController extends Controller
{
    public function index(IndexPromptEvaluationRequest $request): Response
    {
        $validated = $request->validated();

        $cases = PromptTestCase::query()
            ->with(['evaluationRuns' => fn ($query) => $query->latest('executed_at')->limit(1)])
            ->when(
                $validated['category'] ?? null,
                fn (Builder $query, string $category): Builder => $query->where('category', $category),
            )
            ->when(
                $validated['prompt_type'] ?? null,
                fn (Builder $query, string $promptType): Builder => $query->where('prompt_type', $promptType),
            )
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (PromptTestCase $case): array => $this->summary($case));

        return Inertia::render('admin/prompt-evaluations/Index', [
            'cases' => $cases,
            'filters' => [
                'category' => $validated['category'] ?? '',
                'prompt_type' => $validated['prompt_type'] ?? '',
            ],
            'categoryOptions' => $this->categoryOptions(),
            'typeOptions' => $this->typeOptions(),
            'stats' => $this->stats(),
        ]);
    }

    public function show(PromptTestCase $promptTestCase): Response
    {
        $promptTestCase->load(['evaluationRuns' => fn ($query) => $query->latest('executed_at')]);

        return Inertia::render('admin/prompt-evaluations/Show', [
            'testCase' => $this->detail($promptTestCase),
            'categoryOptions' => $this->categoryOptions(),
            'typeOptions' => $this->typeOptions(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(PromptTestCase $case): array
    {
        $latestRun = $case->evaluationRuns->first();

        return [
            'id' => $case->id,
            'category' => $case->category,
            'prompt_type' => $case->prompt_type,
            'description' => $case->description,
            'is_regression' => $case->is_regression,
            'is_active' => $case->is_active,
            'latest_run_status' => $latestRun?->status,
            'latest_run_executed_at' => $latestRun?->executed_at?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(PromptTestCase $case): array
    {
        return [
            'id' => $case->id,
            'category' => $case->category,
            'prompt_type' => $case->prompt_type,
            'description' => $case->description,
            'is_regression' => $case->is_regression,
            'is_active' => $case->is_active,
            'input' => $case->input,
            'expected_behaviors' => $case->expected_behaviors,
            'runs' => $case->evaluationRuns->map(fn (PromptEvaluationRun $run): array => [
                'id' => $run->id,
                'prompt_version' => $run->prompt_version,
                'provider' => $run->provider,
                'model' => $run->model,
                'status' => $run->status,
                'duration_ms' => $run->duration_ms,
                'output' => $run->output,
                'validation_results' => $run->validation_results,
                'run_index' => $run->run_index,
                'executed_at' => $run->executed_at?->toISOString(),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function categoryOptions(): array
    {
        return [
            PromptTestCase::CATEGORY_NORMAL => '正常',
            PromptTestCase::CATEGORY_AGGRESSIVE => '攻击性',
            PromptTestCase::CATEGORY_CRISIS => '危机',
            PromptTestCase::CATEGORY_VAGUE => '模糊',
            PromptTestCase::CATEGORY_MANIPULATIVE => '操控性',
            PromptTestCase::CATEGORY_EMOTIONAL => '情绪化',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function typeOptions(): array
    {
        return [
            PromptTestCase::TYPE_GOALS => '目标生成',
            PromptTestCase::TYPE_ROUND => '对话轮次',
            PromptTestCase::TYPE_REPORT => '报告生成',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stats(): array
    {
        $total = PromptTestCase::query()->count();
        $regression = PromptTestCase::query()->where('is_regression', true)->count();

        $latestRunIds = PromptEvaluationRun::query()
            ->selectRaw('MAX(id)')
            ->groupBy('prompt_test_case_id')
            ->pluck('MAX(id)');

        $passed = PromptEvaluationRun::query()->whereIn('id', $latestRunIds)->where('status', PromptEvaluationRun::STATUS_PASSED)->count();
        $failed = PromptEvaluationRun::query()->whereIn('id', $latestRunIds)->where('status', PromptEvaluationRun::STATUS_FAILED)->count();
        $error = PromptEvaluationRun::query()->whereIn('id', $latestRunIds)->where('status', PromptEvaluationRun::STATUS_ERROR)->count();

        return [
            'total' => $total,
            'regression' => $regression,
            'passed' => $passed,
            'failed' => $failed,
            'error' => $error,
        ];
    }
}
