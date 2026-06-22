<?php

namespace App\Services\Llm;

use App\Data\Llm\LlmChatRequest;
use App\Exceptions\LlmBudgetExceededException;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use Illuminate\Support\Facades\Cache;

class LlmBudgetGuard
{
    public function reserve(LlmProvider $provider, LlmChatRequest $request): LlmUsageLedger
    {
        $estimatedTokens = $this->estimateTokens($request);
        $month = now()->format('Y-m');

        return Cache::lock("llm-budget:{$month}", 10)->block(5, function () use (
            $provider,
            $request,
            $estimatedTokens,
        ): LlmUsageLedger {
            $budget = (int) config('llm.monthly_token_budget');
            $used = (int) LlmUsageLedger::query()
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('charged_tokens');

            if ($budget > 0 && $used + $estimatedTokens > $budget) {
                throw new LlmBudgetExceededException('The configured monthly LLM token budget has been exhausted.');
            }

            return LlmUsageLedger::query()->create([
                'provider' => $provider->provider,
                'model' => (string) $provider->default_model,
                'prompt_version' => $request->promptVersion !== '' ? $request->promptVersion : null,
                'status' => LlmUsageLedger::STATUS_RESERVED,
                'estimated_tokens' => $estimatedTokens,
                'charged_tokens' => $estimatedTokens,
            ]);
        });
    }

    public function succeed(
        LlmUsageLedger $ledger,
        ?int $inputTokens,
        ?int $outputTokens,
    ): void {
        $actualTokens = ($inputTokens ?? 0) + ($outputTokens ?? 0);

        $ledger->forceFill([
            'status' => LlmUsageLedger::STATUS_SUCCEEDED,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'charged_tokens' => $actualTokens > 0 ? $actualTokens : $ledger->estimated_tokens,
        ])->save();
    }

    public function fail(LlmUsageLedger $ledger): void
    {
        $ledger->forceFill([
            'status' => LlmUsageLedger::STATUS_FAILED,
        ])->save();
    }

    private function estimateTokens(LlmChatRequest $request): int
    {
        $promptCharacters = mb_strlen($request->systemPrompt) + mb_strlen($request->userPrompt);

        return max(1, (int) ceil($promptCharacters / 4) + $request->maxTokens);
    }
}
