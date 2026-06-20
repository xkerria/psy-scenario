<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DeletePromptTemplateController extends Controller
{
    public function __invoke(PromptTemplate $promptTemplate): RedirectResponse
    {
        $version = $promptTemplate->version;
        $deletedEvaluationBatchCount = 0;
        $deletedEvaluationRunCount = 0;

        DB::transaction(function () use (
            $promptTemplate,
            &$deletedEvaluationBatchCount,
            &$deletedEvaluationRunCount,
        ): void {
            $lockedTemplate = PromptTemplate::query()
                ->lockForUpdate()
                ->findOrFail($promptTemplate->id);

            if (! $lockedTemplate->canBePermanentlyDeleted()) {
                throw ValidationException::withMessages([
                    'template' => $lockedTemplate->permanentDeletionBlockReason()
                        ?? '该模板不能永久删除。',
                ]);
            }

            $deletedEvaluationBatchCount = $lockedTemplate->evaluationBatchCount();
            $deletedEvaluationRunCount = $lockedTemplate->evaluationRunCount();
            $evaluationBatchIds = $lockedTemplate->evaluationBatches()->pluck('id');

            PromptEvaluationRun::query()
                ->where(function ($query) use ($lockedTemplate, $evaluationBatchIds): void {
                    $query
                        ->where('prompt_template_id', $lockedTemplate->id)
                        ->orWhereIn('prompt_evaluation_batch_id', $evaluationBatchIds);
                })
                ->delete();
            $lockedTemplate->delete();
        });

        $evaluationSummary = $deletedEvaluationBatchCount > 0 || $deletedEvaluationRunCount > 0
            ? "，同时清理 {$deletedEvaluationBatchCount} 个评估批次和 {$deletedEvaluationRunCount} 条评估记录"
            : '';

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "已永久删除草稿 {$version}{$evaluationSummary}。",
        ]);

        return to_route('admin.prompt-templates.index');
    }
}
