<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePromptTemplateEvaluationRequest;
use App\Jobs\RunPromptEvaluationCase;
use App\Models\PromptEvaluationBatch;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PromptTemplateEvaluationController extends Controller
{
    public function __invoke(
        StorePromptTemplateEvaluationRequest $request,
        PromptTemplate $promptTemplate,
    ): RedirectResponse {
        abort_if($promptTemplate->archived_at !== null, 422, '已归档模板不能运行评估，请先恢复。');

        $validated = $request->validated();

        $caseIds = PromptTestCase::query()
            ->where('is_active', true)
            ->where('prompt_type', $promptTemplate->type)
            ->when(
                $validated['scope'] === PromptEvaluationBatch::SCOPE_REGRESSION,
                fn ($query) => $query->where('is_regression', true),
            )
            ->pluck('id');

        if ($caseIds->isEmpty()) {
            throw ValidationException::withMessages([
                'scope' => '当前范围没有可运行的测试案例。',
            ]);
        }

        $batch = DB::transaction(function () use ($promptTemplate, $validated, $caseIds): PromptEvaluationBatch {
            $batch = PromptEvaluationBatch::query()->create([
                'prompt_template_id' => $promptTemplate->id,
                'mode' => $validated['mode'],
                'scope' => $validated['scope'],
                'status' => PromptEvaluationBatch::STATUS_PENDING,
                'total_cases' => $caseIds->count(),
            ]);

            foreach ($caseIds as $caseId) {
                RunPromptEvaluationCase::dispatch($batch->id, $caseId)->afterCommit();
            }

            return $batch;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "已提交 {$batch->total_cases} 个评估案例。",
        ]);

        return to_route('admin.prompt-templates.edit', $promptTemplate);
    }
}
