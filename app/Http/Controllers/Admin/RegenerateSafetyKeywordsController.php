<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\LlmBudgetExceededException;
use App\Http\Controllers\Controller;
use App\Jobs\RegenerateSafetyKeywords;
use App\LlmOperation;
use App\Services\Llm\LlmUsageReservationManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RegenerateSafetyKeywordsController extends Controller
{
    public function __invoke(
        Request $request,
        LlmUsageReservationManager $reservationManager,
    ): RedirectResponse {
        $resourceId = (string) Str::ulid();
        try {
            $reservation = $reservationManager->reserve(
                LlmOperation::SafetyKeywords,
                $resourceId,
                $request->user()->id,
                ipAddress: $request->ip(),
            );
        } catch (LlmBudgetExceededException $exception) {
            throw ValidationException::withMessages([
                'usage' => $exception->getMessage(),
            ]);
        }

        if ($reservation === null) {
            throw ValidationException::withMessages([
                'usage' => '真实 LLM 已停止或尚未配置可用提供商。',
            ]);
        }

        RegenerateSafetyKeywords::dispatch(reservationResourceId: $resourceId)
            ->onQueue('evaluations');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'AI 关键词生成任务已提交，正在后台处理中，完成后请刷新页面查看。',
        ]);

        return to_route('admin.safety-keywords.index');
    }
}
