<?php

namespace App\Services\Llm;

use App\Data\Llm\LlmUsageContext;
use App\Exceptions\LlmRealRequestsDisabledException;
use App\LlmOperation;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;

class LlmUsageReservationManager
{
    public function __construct(
        private readonly LlmBudgetGuard $budgetGuard,
    ) {}

    public function reserve(
        LlmOperation $operation,
        string $resourceId,
        ?string $userId = null,
        ?string $trainingSessionId = null,
        ?string $ipAddress = null,
        int $attempt = 1,
    ): ?LlmUsageLedger {
        $provider = $this->activeProvider();

        if ($provider === null) {
            return null;
        }

        try {
            return $this->budgetGuard->reserveEstimated(
                $provider,
                $operation->estimatedTokens(),
                $this->context(
                    $operation,
                    $resourceId,
                    $userId,
                    $trainingSessionId,
                    $ipAddress,
                    $attempt,
                ),
            );
        } catch (LlmRealRequestsDisabledException) {
            return null;
        }
    }

    public function context(
        LlmOperation $operation,
        string $resourceId,
        ?string $userId = null,
        ?string $trainingSessionId = null,
        ?string $ipAddress = null,
        int $attempt = 1,
    ): LlmUsageContext {
        return new LlmUsageContext(
            userId: $userId,
            trainingSessionId: $trainingSessionId,
            trainingRoundId: $this->trainingRoundId($operation, $resourceId),
            operation: $operation->value,
            reservationKey: $this->reservationKey($operation, $resourceId),
            ipAddress: $ipAddress,
            attempt: $attempt,
        );
    }

    public function reservationKey(LlmOperation $operation, string $resourceId): string
    {
        return "{$operation->value}:{$resourceId}";
    }

    private function trainingRoundId(LlmOperation $operation, string $resourceId): ?string
    {
        return match ($operation) {
            LlmOperation::TrainingRound, LlmOperation::TrainingSafety => $resourceId,
            default => null,
        };
    }

    private function activeProvider(): ?LlmProvider
    {
        return LlmProvider::query()
            ->where('is_default', true)
            ->where('is_enabled', true)
            ->whereNotNull('api_key')
            ->whereNotNull('base_url')
            ->whereNotNull('default_model')
            ->first();
    }
}
