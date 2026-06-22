<?php

namespace App;

enum LlmOperation: string
{
    case TrainingGoals = 'training_goals';

    case TrainingSafety = 'training_safety';

    case TrainingRound = 'training_round';

    case TrainingReport = 'training_report';

    case PromptEvaluation = 'prompt_evaluation';

    case SafetyKeywords = 'safety_keywords';

    public function estimatedTokens(): int
    {
        return match ($this) {
            self::TrainingSafety => 600,
            self::TrainingGoals => 1800,
            self::TrainingRound => 2400,
            self::TrainingReport => 3200,
            self::PromptEvaluation => 3200,
            self::SafetyKeywords => 4000,
        };
    }
}
