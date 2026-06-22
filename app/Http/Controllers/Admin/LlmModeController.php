<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLlmModeRequest;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LlmModeController extends Controller
{
    public function __invoke(UpdateLlmModeRequest $request): RedirectResponse
    {
        $mode = $request->validated('llm_mode');

        DB::transaction(function () use ($mode): void {
            TrainingSetting::current()->update(['llm_mode' => $mode]);

            if ($mode === TrainingSetting::LLM_MODE_FAKE) {
                LlmUsageLedger::query()
                    ->where('status', LlmUsageLedger::STATUS_RESERVED)
                    ->update([
                        'status' => LlmUsageLedger::STATUS_RELEASED,
                        'charged_tokens' => 0,
                        'updated_at' => now(),
                    ]);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $mode === TrainingSetting::LLM_MODE_LIVE
                ? '真实 LLM 已恢复。'
                : '真实 LLM 已停止，系统已切换至 Fake 模式。',
        ]);

        return to_route('admin.usage-controls.edit');
    }
}
