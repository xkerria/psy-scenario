<?php

namespace App\Services\Llm;

use App\Contracts\LlmClient;
use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmChatResponse;
use App\Models\LlmProvider;

class LlmClientManager
{
    public function __construct(
        private readonly OpenAiCompatibleClient $openAiCompatibleClient,
        private readonly AnthropicClient $anthropicClient,
    ) {}

    public function complete(LlmProvider $provider, LlmChatRequest $request): LlmChatResponse
    {
        return $this->clientFor($provider)->complete($provider, $request);
    }

    private function clientFor(LlmProvider $provider): LlmClient
    {
        if ($provider->provider === LlmProvider::PROVIDER_ANTHROPIC) {
            return $this->anthropicClient;
        }

        return $this->openAiCompatibleClient;
    }
}
