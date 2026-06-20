<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexPromptTemplateRequest;
use App\Http\Requests\Admin\UpdatePromptTemplateRequest;
use App\Models\PromptTemplate;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PromptTemplateController extends Controller
{
    public function index(IndexPromptTemplateRequest $request): Response
    {
        $showArchived = $request->validated('show_archived', false);

        $templates = PromptTemplate::query()
            ->visible($showArchived)
            ->orderBy('type')
            ->orderBy('version')
            ->get()
            ->map(fn (PromptTemplate $template): array => [
                'id' => $template->id,
                'version' => $template->version,
                'type' => $template->type,
                'revision' => $template->revision,
                'system_prompt' => $template->system_prompt,
                'user_prompt_template' => $template->user_prompt_template,
                'is_active' => $template->is_active,
                'archived_at' => $template->archived_at?->toISOString(),
                'can_delete' => $template->canBePermanentlyDeleted(),
                'delete_block_reason' => $template->permanentDeletionBlockReason(),
                'evaluation_batch_count' => $template->evaluationBatchCount(),
                'evaluation_run_count' => $template->evaluationRunCount(),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/prompt-templates/Index', [
            'templates' => $templates,
            'typeOptions' => $this->typeOptions(),
            'showArchived' => $showArchived,
        ]);
    }

    public function edit(PromptTemplate $promptTemplate): Response
    {
        $promptTemplate->load([
            'evaluationBatches' => fn ($query) => $query->latest()->limit(10),
        ]);

        return Inertia::render('admin/prompt-templates/Edit', [
            'template' => [
                'id' => $promptTemplate->id,
                'version' => $promptTemplate->version,
                'type' => $promptTemplate->type,
                'revision' => $promptTemplate->revision,
                'system_prompt' => $promptTemplate->system_prompt,
                'user_prompt_template' => $promptTemplate->user_prompt_template,
                'is_active' => $promptTemplate->is_active,
                'archived_at' => $promptTemplate->archived_at?->toISOString(),
            ],
            'typeOptions' => $this->typeOptions(),
            'nextVersion' => $promptTemplate->nextVersion(),
            'canActivate' => ! $promptTemplate->is_active && $promptTemplate->canBeActivated(),
            'canDelete' => $promptTemplate->canBePermanentlyDeleted(),
            'deleteBlockReason' => $promptTemplate->permanentDeletionBlockReason(),
            'evaluationBatchCount' => $promptTemplate->evaluationBatchCount(),
            'evaluationRunCount' => $promptTemplate->evaluationRunCount(),
            'evaluationBatches' => $promptTemplate->evaluationBatches
                ->map(fn ($batch): array => [
                    'id' => $batch->id,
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
                ->values()
                ->all(),
        ]);
    }

    public function update(
        UpdatePromptTemplateRequest $request,
        PromptTemplate $promptTemplate,
    ): RedirectResponse {
        abort_if($promptTemplate->archived_at !== null, 422, '已归档模板不能创建新版本，请先恢复。');

        $newTemplate = $promptTemplate->createNextVersion($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "已创建草稿版本 {$newTemplate->version}。",
        ]);

        return to_route('admin.prompt-templates.edit', $newTemplate);
    }

    /**
     * @return array<string, string>
     */
    private function typeOptions(): array
    {
        return [
            PromptTemplate::TYPE_GOALS => '目标生成',
            PromptTemplate::TYPE_ROUND => '对话轮次',
            PromptTemplate::TYPE_REPORT => '报告生成',
            PromptTemplate::TYPE_SAFETY => '安全分类',
            PromptTemplate::TYPE_SAFETY_SEED => '安全关键词生成',
        ];
    }
}
