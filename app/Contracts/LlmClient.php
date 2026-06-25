<?php

namespace App\Contracts;

use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmChatResponse;
use App\Models\LlmProvider;

interface LlmClient
{
    public function complete(LlmProvider $provider, LlmChatRequest $request): LlmChatResponse;
}
