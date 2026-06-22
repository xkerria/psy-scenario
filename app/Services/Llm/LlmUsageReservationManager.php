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
    ): LlmUsageContext {
        return new LlmUsageContext(
            userId: $userId,
            trainingSessionId: $trainingSessionId,
            operation: $operation->value,
            reservationKey: $this->reservationKey($operation, $resourceId),
            ipAddress: $ipAddress,
        );
    }

    public function reservationKey(LlmOperation $operation, string $resourceId): string
    {
        return "{$operation->value}:{$resourceId}";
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
