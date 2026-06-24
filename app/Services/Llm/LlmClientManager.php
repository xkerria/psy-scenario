<?php

namespace App\Services\Llm;

use App\Contracts\LlmClient;
use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmChatResponse;
use App\Data\Llm\LlmUsageContext;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;

class LlmClientManager
{
    public function __construct(
        private readonly OpenAiCompatibleClient $openAiCompatibleClient,
        private readonly AnthropicClient $anthropicClient,
        private readonly LlmBudgetGuard $budgetGuard,
    ) {}

    public function complete(
        LlmProvider $provider,
        LlmChatRequest $request,
        ?LlmUsageContext $context = null,
    ): LlmChatResponse {
        $ledger = $this->budgetGuard->reserve($provider, $request, $context);
        $startedAt = hrtime(true);

        try {
            $response = $this->clientFor($provider)->complete($provider, $request);
            $this->budgetGuard->succeed(
                $ledger,
                $response->inputTokens,
                $response->outputTokens,
                $this->durationMs($startedAt),
            );

            return $response;
        } catch (\Throwable $exception) {
            $this->budgetGuard->fail($ledger, $this->durationMs($startedAt), $exception);

            throw $exception;
        }
    }

    public function fallback(
        ?LlmUsageContext $context,
        string $fallbackType = LlmUsageLedger::FALLBACK_LOCAL,
        ?string $reason = null,
    ): void {
        if ($context === null) {
            return;
        }

        $this->budgetGuard->fallback($context, $fallbackType, $reason);
    }

    private function clientFor(LlmProvider $provider): LlmClient
    {
        if ($provider->provider === LlmProvider::PROVIDER_ANTHROPIC) {
            return $this->anthropicClient;
        }

        return $this->openAiCompatibleClient;
    }

    private function durationMs(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }
}
