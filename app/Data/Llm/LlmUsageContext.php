<?php

namespace App\Data\Llm;

final readonly class LlmUsageContext
{
    public function __construct(
        public ?string $userId = null,
        public ?string $trainingSessionId = null,
        public ?string $trainingRoundId = null,
        public string $operation = 'unknown',
        public ?string $reservationKey = null,
        public ?string $ipAddress = null,
        public int $attempt = 1,
    ) {}

    public function ipAddressHash(): ?string
    {
        return $this->ipAddress !== null
            ? hash('sha256', $this->ipAddress)
            : null;
    }
}
