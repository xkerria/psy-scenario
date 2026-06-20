<?php

namespace App\Data\Llm;

final readonly class LlmConnectionTestResult
{
    public function __construct(
        public bool $successful,
        public string $message,
        public string $provider,
        public string $model,
        public int $durationMs,
        public int $statusCode,
        public ?string $errorCode = null,
    ) {}

    /**
     * @return array{
     *     successful: bool,
     *     message: string,
     *     provider: string,
     *     model: string,
     *     duration_ms: int,
     *     error_code: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'successful' => $this->successful,
            'message' => $this->message,
            'provider' => $this->provider,
            'model' => $this->model,
            'duration_ms' => $this->durationMs,
            'error_code' => $this->errorCode,
        ];
    }
}
