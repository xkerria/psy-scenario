<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexPromptEvaluationRequest;
use App\Models\PromptEvaluationBatch;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class PromptEvaluationController extends Controller
{
    public function index(IndexPromptEvaluationRequest $request): Response
    {
        $validated = $request->validated();

        $promptTemplateId = $validated['prompt_template_id'] ?? null;
        $selectedTemplate = $promptTemplateId !== null
            ? PromptTemplate::query()->findOrFail($promptTemplateId)
            : null;

        $cases = PromptTestCase::query()
            ->with(['evaluationRuns' => fn ($query) => $query
                ->when(
                    $promptTemplateId,
                    fn (Builder $query, string $templateId): Builder => $query->where('prompt_template_id', $templateId),
                )
                ->latest('executed_at')
                ->limit(1)])
            ->when(
                $validated['category'] ?? null,
                fn (Builder $query, string $category): Builder => $query->where('category', $category),
            )
            ->when(
                $validated['prompt_type'] ?? null,
                fn (Builder $query, string $promptType): Builder => $query->where('prompt_type', $promptType),
            )
            ->when(
                $selectedTemplate,
                fn (Builder $query, PromptTemplate $template): Builder => $query->where('prompt_type', $template->type),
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
                'prompt_template_id' => $promptTemplateId ?? '',
            ],
            'categoryOptions' => $this->categoryOptions(),
            'typeOptions' => $this->typeOptions(),
            'templateOptions' => PromptTemplate::query()
                ->orderBy('type')
                ->orderByDesc('revision')
                ->get(['id', 'version', 'type', 'is_active'])
                ->map(fn (PromptTemplate $template): array => [
                    'id' => $template->id,
                    'version' => $template->version,
                    'type' => $template->type,
                    'is_active' => $template->is_active,
                ])
                ->all(),
            'batches' => PromptEvaluationBatch::query()
                ->with('promptTemplate:id,version')
                ->when(
                    $promptTemplateId,
                    fn (Builder $query, string $templateId): Builder => $query->where('prompt_template_id', $templateId),
                )
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (PromptEvaluationBatch $batch): array => [
                    'id' => $batch->id,
                    'prompt_template_id' => $batch->prompt_template_id,
                    'prompt_version' => $batch->promptTemplate->version,
                    'mode' => $batch->mode,
                    'scope' => $batch->scope,
                    'status' => $batch->status,
                    'total_cases' => $batch->total_cases,
                    'completed_cases' => $batch->completed_cases,
                    'passed_cases' => $batch->passed_cases,
                    'failed_cases' => $batch->failed_cases,
                    'error_cases' => $batch->error_cases,
                    'created_at' => $batch->created_at?->toISOString(),
                ])
                ->all(),
            'stats' => $this->stats($promptTemplateId, $selectedTemplate?->type),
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
    private function stats(?string $promptTemplateId = null, ?string $promptType = null): array
    {
        $total = PromptTestCase::query()
            ->when($promptType, fn (Builder $query, string $type): Builder => $query->where('prompt_type', $type))
            ->count();
        $regression = PromptTestCase::query()
            ->where('is_regression', true)
            ->when($promptType, fn (Builder $query, string $type): Builder => $query->where('prompt_type', $type))
            ->count();

        $latestRunIds = PromptEvaluationRun::query()
            ->when(
                $promptTemplateId,
                fn (Builder $query, string $templateId): Builder => $query->where('prompt_template_id', $templateId),
            )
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
