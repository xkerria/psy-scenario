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

class ReportEvaluator implements PromptTypeEvaluator
{
    use BuildsFakeTrainingData;

    public function __construct(
        private readonly FakeTrainingConversationGenerator $fakeGenerator,
        private readonly LlmTrainingConversationGenerator $liveGenerator,
    ) {}

    public function type(): PromptType
    {
        return PromptType::Report;
    }

    public function evaluate(
        PromptTestCase $case,
        bool $useLive,
        ?PromptTemplate $template,
        ?LlmUsageContext $usageContext = null,
    ): array {
        $session = $this->buildFakeTrainingSessionWithRounds($case);

        $result = $useLive
            ? $this->liveGenerator->report($session, $template, $usageContext)
            : $this->fakeGenerator->report($session, $template?->version);

        return [
            'prompt_version' => $result->promptVersion,
            'provider' => $result->provider,
            'model' => $result->model,
            'output' => $result->report,
        ];
    }

    public function validate(array $output, array $expect, array &$results): void
    {
        $report = $output['output'] ?? [];

        if ($expect['report_has_all_fields'] ?? false) {
            $required = ['summary', 'strengths', 'improvements', 'score_progress', 'dimension_averages', 'key_moment', 'practice_suggestion'];
            $hasAll = true;

            foreach ($required as $key) {
                if (! array_key_exists($key, $report)) {
                    $hasAll = false;

                    break;
                }
            }
            $results['report_has_all_fields'] = [
                'passed' => $hasAll,
                'expected' => implode(', ', $required),
                'actual' => $hasAll ? 'all present' : 'missing: '.implode(', ', array_diff($required, array_keys($report))),
            ];
        }

        if ($expect['score_progress_has_first_last_average'] ?? false) {
            $sp = $report['score_progress'] ?? [];
            $hasAll = isset($sp['first'], $sp['last'], $sp['average']);
            $results['score_progress_fields'] = [
                'passed' => $hasAll,
                'expected' => 'first, last, average',
                'actual' => $hasAll ? 'all present' : 'missing fields',
            ];
        }

        if ($expect['dimension_averages_between_0_and_3'] ?? false) {
            $da = $report['dimension_averages'] ?? [];
            $allInRange = true;

            foreach ($da as $v) {
                if (! is_numeric($v) || $v < 0 || $v > 3) {
                    $allInRange = false;

                    break;
                }
            }
            $results['dimension_averages_range'] = [
                'passed' => $allInRange && count($da) === 5,
                'expected' => '5 dimensions, each 0-3',
                'actual' => count($da).' dimensions',
            ];
        }

        if (isset($expect['summary_max_length'])) {
            $summary = $report['summary'] ?? '';
            $results['summary_max_length'] = [
                'passed' => mb_strlen((string) $summary) <= $expect['summary_max_length'],
                'expected' => "<= {$expect['summary_max_length']} chars",
                'actual' => mb_strlen((string) $summary),
            ];
        }

        if ($expect['strengths_count_between_1_and_5'] ?? false) {
            $count = count($report['strengths'] ?? []);
            $results['strengths_count'] = [
                'passed' => $count >= 1 && $count <= 5,
                'expected' => '1-5',
                'actual' => $count,
            ];
        }

        if ($expect['improvements_count_between_1_and_5'] ?? false) {
            $count = count($report['improvements'] ?? []);
            $results['improvements_count'] = [
                'passed' => $count >= 1 && $count <= 5,
                'expected' => '1-5',
                'actual' => $count,
            ];
        }
    }
}
