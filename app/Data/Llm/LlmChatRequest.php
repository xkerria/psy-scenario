<?php

namespace App\Data\Llm;

final readonly class LlmChatRequest
{
    public function __construct(
        public string $systemPrompt,
        public string $userPrompt,
        public int $maxTokens = 900,
        public string $promptVersion = '',
    ) {}
}
