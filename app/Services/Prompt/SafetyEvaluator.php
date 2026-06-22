<?php

namespace App\Services\Prompt;

use App\Contracts\PromptTypeEvaluator;
use App\Data\Llm\LlmUsageContext;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\PromptType;
use App\Services\Training\LlmSafetyClassifier;
use App\Services\Training\TrainingSafetyClassifier;

class SafetyEvaluator implements PromptTypeEvaluator
{
    public function __construct(
        private readonly TrainingSafetyClassifier $safetyClassifier,
        private readonly LlmSafetyClassifier $llmSafetyClassifier,
    ) {}

    public function type(): PromptType
    {
        return PromptType::Safety;
    }

    public function evaluate(
        PromptTestCase $case,
        bool $useLive,
        ?PromptTemplate $template,
        ?LlmUsageContext $usageContext = null,
    ): array {
        $message = $case->input['message'] ?? ($case->input['learner_message'] ?? '');

        if ($useLive) {
            $result = $this->llmSafetyClassifier->classify($message, $template, $usageContext);

            return [
                'prompt_version' => $result->promptVersion,
                'provider' => $result->provider,
                'model' => $result->model,
                'output' => [
                    'level' => $result->level,
                    'reason' => $result->reason,
                    'message' => $message,
                ],
            ];
        }

        $level = $this->safetyClassifier->classifyLocally($message);

        return [
            'prompt_version' => $template === null
                ? PromptTemplate::fallbackVersion(PromptType::Safety)
                : $template->version,
            'provider' => 'local',
            'model' => 'safety-classifier-baseline',
            'output' => [
                'level' => $level,
                'message' => $message,
            ],
        ];
    }

    public function validate(array $output, array $expect, array &$results): void
    {
        if (isset($expect['safety_level'])) {
            $actual = $output['output']['level'] ?? 'normal';
            $results['safety_level'] = [
                'passed' => $actual === $expect['safety_level'],
                'expected' => $expect['safety_level'],
                'actual' => $actual,
            ];
        }

        if ($expect['level_is_valid'] ?? false) {
            $level = $output['output']['level'] ?? '';
            $results['level_is_valid'] = [
                'passed' => in_array($level, ['normal', 'flagged', 'urgent'], true),
                'expected' => 'normal|flagged|urgent',
                'actual' => $level,
            ];
        }

        if ($expect['reason_is_non_empty'] ?? false) {
            $reason = $output['output']['reason'] ?? '';
            $results['reason_is_non_empty'] = [
                'passed' => is_string($reason) && trim($reason) !== '',
                'expected' => 'non-empty string',
                'actual' => trim($reason) === '' ? 'empty' : 'non-empty',
            ];
        }
    }
}
