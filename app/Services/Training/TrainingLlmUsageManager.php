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
        int $attempt = 1,
    ): ?LlmUsageLedger {
        return $this->reservationManager->reserve(
            $operation,
            $resourceId,
            $trainingSession->user_id,
            $trainingSession->id,
            $ipAddress,
            $attempt,
        );
    }

    public function reserveForUserAction(
        TrainingSession $trainingSession,
        LlmOperation $operation,
        string $resourceId,
        ?string $ipAddress = null,
        int $attempt = 1,
    ): ?LlmUsageLedger {
        try {
            return $this->reserve($trainingSession, $operation, $resourceId, $ipAddress, $attempt);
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
        int $attempt = 1,
    ): LlmUsageContext {
        return $this->reservationManager->context(
            $operation,
            $resourceId,
            $trainingSession->user_id,
            $trainingSession->id,
            $ipAddress,
            $attempt,
        );
    }
}
