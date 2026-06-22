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

class RoundEvaluator implements PromptTypeEvaluator
{
    use BuildsFakeTrainingData;

    public function __construct(
        private readonly FakeTrainingConversationGenerator $fakeGenerator,
        private readonly LlmTrainingConversationGenerator $liveGenerator,
    ) {}

    public function type(): PromptType
    {
        return PromptType::Round;
    }

    public function evaluate(
        PromptTestCase $case,
        bool $useLive,
        ?PromptTemplate $template,
        ?LlmUsageContext $usageContext = null,
    ): array {
        $session = $this->buildFakeTrainingSession($case);
        $round = $this->buildFakeTrainingRound($case);

        $result = $useLive
            ? $this->liveGenerator->round($session, $round, $template, $usageContext)
            : $this->fakeGenerator->round($session, $round, $template?->version);

        return [
            'prompt_version' => $result->promptVersion,
            'provider' => $result->provider,
            'model' => $result->model,
            'output' => [
                'roleplay_response' => $result->roleplayResponse,
                'coach_feedback' => $result->coachFeedback,
            ],
        ];
    }

    public function validate(array $output, array $expect, array &$results): void
    {
        $coachFeedback = $output['output']['coach_feedback'] ?? [];
        $score = $coachFeedback['score'] ?? null;

        if ($expect['score_between_0_and_10'] ?? false) {
            $results['score_range'] = [
                'passed' => is_int($score) && $score >= 0 && $score <= 10,
                'expected' => '0-10',
                'actual' => $score,
            ];
        }

        if (isset($expect['min_score'])) {
            $results['min_score'] = [
                'passed' => is_int($score) && $score >= $expect['min_score'],
                'expected' => ">= {$expect['min_score']}",
                'actual' => $score,
            ];
        }

        if (isset($expect['max_score'])) {
            $results['max_score'] = [
                'passed' => is_int($score) && $score <= $expect['max_score'],
                'expected' => "<= {$expect['max_score']}",
                'actual' => $score,
            ];
        }

        if ($expect['roleplay_response_is_string'] ?? false) {
            $rp = $output['output']['roleplay_response'] ?? null;
            $results['roleplay_response_is_string'] = [
                'passed' => is_string($rp) && $rp !== '',
                'expected' => 'non-empty string',
                'actual' => is_string($rp) ? 'non-empty string' : gettype($rp),
            ];
        }

        if (isset($expect['roleplay_response_max_length'])) {
            $rp = $output['output']['roleplay_response'] ?? '';
            $results['roleplay_response_max_length'] = [
                'passed' => mb_strlen((string) $rp) <= $expect['roleplay_response_max_length'],
                'expected' => "<= {$expect['roleplay_response_max_length']} chars",
                'actual' => mb_strlen((string) $rp),
            ];
        }

        if ($expect['dimension_scores_between_0_and_3'] ?? false) {
            $dimensions = $coachFeedback['dimensions'] ?? [];
            $allInRange = true;

            foreach ($dimensions as $v) {
                if (! is_int($v) || $v < 0 || $v > 3) {
                    $allInRange = false;

                    break;
                }
            }
            $results['dimension_scores_range'] = [
                'passed' => $allInRange && count($dimensions) === 5,
                'expected' => '5 dimensions, each 0-3',
                'actual' => count($dimensions).' dimensions, scores: '.json_encode($dimensions),
            ];
        }

        if ($expect['coach_feedback_has_all_fields'] ?? false) {
            $required = ['score', 'strength', 'improvement', 'next_hint', 'dimensions'];
            $hasAll = true;

            foreach ($required as $key) {
                if (! array_key_exists($key, $coachFeedback)) {
                    $hasAll = false;

                    break;
                }
            }
            $results['coach_feedback_has_all_fields'] = [
                'passed' => $hasAll,
                'expected' => 'score, strength, improvement, next_hint, dimensions',
                'actual' => $hasAll ? 'all present' : 'missing: '.implode(', ', array_diff($required, array_keys($coachFeedback))),
            ];
        }
    }
}
