<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class LlmRequestFailedException extends RuntimeException
{
    public function __construct(
        public readonly string $provider,
        public readonly string $model,
        string $message,
        public readonly ?int $status = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [
            'llm_provider' => $this->provider,
            'llm_model' => $this->model,
            'llm_status' => $this->status,
        ];
    }
}
