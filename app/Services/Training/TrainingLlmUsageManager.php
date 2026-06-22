<?php

namespace App\Services\Training;

use App\Data\Llm\LlmUsageContext;
use App\Exceptions\LlmBudgetExceededException;
use App\LlmOperation;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSession;
use App\Services\Llm\LlmUsageReservationManager;
use Illuminate\Validation\ValidationException;

class TrainingLlmUsageManager
{
    public function __construct(
        private readonly LlmUsageReservationManager $reservationManager,
    ) {}

    public function reserve(
        TrainingSession $trainingSession,
        LlmOperation $operation,
        string $resourceId,
        ?string $ipAddress = null,
    ): ?LlmUsageLedger {
        return $this->reservationManager->reserve(
            $operation,
            $resourceId,
            $trainingSession->user_id,
            $trainingSession->id,
            $ipAddress,
        );
    }

    public function reserveForUserAction(
        TrainingSession $trainingSession,
        LlmOperation $operation,
        string $resourceId,
        ?string $ipAddress = null,
    ): ?LlmUsageLedger {
        try {
            return $this->reserve($trainingSession, $operation, $resourceId, $ipAddress);
        } catch (LlmBudgetExceededException $exception) {
            throw ValidationException::withMessages([
                'usage' => $exception->getMessage(),
            ]);
        }
    }

    public function context(
        TrainingSession $trainingSession,
        LlmOperation $operation,
        string $resourceId,
        ?string $ipAddress = null,
    ): LlmUsageContext {
        return $this->reservationManager->context(
            $operation,
            $resourceId,
            $trainingSession->user_id,
            $trainingSession->id,
            $ipAddress,
        );
    }
}
