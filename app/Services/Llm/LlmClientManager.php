<?php

namespace App\Services\Llm;

use App\Contracts\LlmClient;
use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmChatResponse;
use App\Data\Llm\LlmUsageContext;
use App\Models\LlmProvider;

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

        try {
            $response = $this->clientFor($provider)->complete($provider, $request);
            $this->budgetGuard->succeed($ledger, $response->inputTokens, $response->outputTokens);

            return $response;
        } catch (\Throwable $exception) {
            $this->budgetGuard->fail($ledger);

            throw $exception;
        }
    }

    private function clientFor(LlmProvider $provider): LlmClient
    {
        if ($provider->provider === LlmProvider::PROVIDER_ANTHROPIC) {
            return $this->anthropicClient;
        }

        return $this->openAiCompatibleClient;
    }
}
