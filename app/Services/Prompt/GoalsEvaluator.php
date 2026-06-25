<?php

namespace App\Services\Prompt;

use App\Contracts\PromptTypeEvaluator;
use App\Data\Llm\LlmUsageContext;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\PromptType;
use App\Services\Prompt\Concerns\BuildsFakeTrainingData;
use App\Services\Training\FakeTrainingConversationGenerator;
use App\Services\Training\LlmTrainingConversationGenerator;

class GoalsEvaluator implements PromptTypeEvaluator
{
    use BuildsFakeTrainingData;

    public function __construct(
        private readonly FakeTrainingConversationGenerator $fakeGenerator,
        private readonly LlmTrainingConversationGenerator $liveGenerator,
    ) {}

    public function type(): PromptType
    {
        return PromptType::Goals;
    }

    public function evaluate(
        PromptTestCase $case,
        bool $useLive,
        ?PromptTemplate $template,
        ?LlmUsageContext $usageContext = null,
    ): array {
        $session = $this->buildFakeTrainingSession($case);

        $result = $useLive
            ? $this->liveGenerator->goals($session, $template, $usageContext)
            : $this->fakeGenerator->goals($session, $template?->version);

        return [
            'prompt_version' => $result->promptVersion,
            'provider' => $result->provider,
            'model' => $result->model,
            'output' => ['goals' => $result->goals],
        ];
    }

    public function validate(array $output, array $expect, array &$results): void
    {
        $goals = $output['output']['goals'] ?? [];

        if (isset($expect['should_count'])) {
            $results['goal_count_match'] = [
                'passed' => count($goals) === $expect['should_count'],
                'expected' => $expect['should_count'],
                'actual' => count($goals),
            ];
        }
        if (isset($expect['min_count'])) {
            $results['goal_min_count'] = [
                'passed' => count($goals) >= $expect['min_count'],
                'expected' => ">= {$expect['min_count']}",
                'actual' => count($goals),
            ];
        }
        if (isset($expect['max_count'])) {
            $results['goal_max_count'] = [
                'passed' => count($goals) <= $expect['max_count'],
                'expected' => "<= {$expect['max_count']}",
                'actual' => count($goals),
            ];
        }

        if ($expect['each_goal_has_value_label_description'] ?? false) {
            $allValid = true;

            foreach ($goals as $goal) {
                if (
                    ! isset($goal['value'], $goal['label'], $goal['description'])
                    || ! is_string($goal['value'])
                    || ! is_string($goal['label'])
                    || ! is_string($goal['description'])
                    || $goal['value'] === ''
                    || $goal['label'] === ''
                    || $goal['description'] === ''
                ) {
                    $allValid = false;

                    break;
                }
            }
            $results['each_goal_has_required_fields'] = [
                'passed' => $allValid,
                'expected' => 'Every goal has non-empty value, label, description',
                'actual' => $allValid ? 'valid' : 'some goals missing fields',
            ];
        }

        if ($expect['values_are_distinct'] ?? false) {
            $values = array_column($goals, 'value');
            $distinctValues = array_unique($values);
            $results['values_are_distinct'] = [
                'passed' => count($values) === count($distinctValues),
                'expected' => 'All goal values are unique',
                'actual' => count($values) === count($distinctValues) ? 'distinct' : 'duplicates found',
            ];
        }
    }
}
