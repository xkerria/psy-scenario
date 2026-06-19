<?php

namespace App\Data\Llm;

final readonly class LlmChatResponse
{
    public function __construct(
        public string $content,
        public ?int $inputTokens = null,
        public ?int $outputTokens = null,
    ) {}
}
