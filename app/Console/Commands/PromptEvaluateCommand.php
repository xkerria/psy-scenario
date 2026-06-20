<?php

namespace App\Console\Commands;

use App\Models\PromptEvaluationBatch;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\Models\TrainingRound;
use App\Models\TrainingScenario;
use App\Models\TrainingSession;
use App\Services\Training\FakeTrainingConversationGenerator;
use App\Services\Training\LlmTrainingConversationGenerator;
use App\Services\Training\TrainingSafetyClassifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Throwable;

#[Signature('prompt:evaluate
    {--type= : Filter by prompt type (goals|round|report)}
    {--cases= : Comma-separated case IDs to run}
    {--regression : Only run regression cases}
    {--live : Use real LLM instead of fake generator}
    {--template= : Evaluate a specific prompt template without activating it}
    {--batch= : Attach runs to a prompt evaluation batch}
    {--repeat=1 : Number of repeated runs per case for stability testing}
    {--output=table : Output format (table|json)}
')]
#[Description('Evaluate prompt test cases against the conversation generator and record results.')]
class PromptEvaluateCommand extends Command
{
    public function handle(
        FakeTrainingConversationGenerator $fakeGenerator,
        LlmTrainingConversationGenerator $liveGenerator,
        TrainingSafetyClassifier $safetyClassifier,
    ): int {
        $promptTemplate = $this->option('template')
            ? PromptTemplate::query()->findOrFail((string) $this->option('template'))
            : null;
        $batch = $this->option('batch')
            ? PromptEvaluationBatch::query()->findOrFail((string) $this->option('batch'))
            : null;
        $cases = $this->loadCases($promptTemplate);

        if ($cases->isEmpty()) {
            $this->warn('No matching test cases found.');

            return self::SUCCESS;
        }

        $repeat = max(1, min(10, (int) $this->option('repeat')));
        $results = Collection::make([]);
        $total = $cases->count() * $repeat;
        $progress = $this->output->createProgressBar($total);
        $progress->start();

        foreach ($cases as $case) {
            for ($runIndex = 0; $runIndex < $repeat; $runIndex++) {
                $results->push($this->evaluateCase(
                    $case,
                    $fakeGenerator,
                    $liveGenerator,
                    $safetyClassifier,
                    $runIndex,
                    $promptTemplate,
                    $batch,
                ));
                $progress->advance();
            }
        }

        $progress->finish();
        $this->newLine(2);

        $this->renderResults($results, $cases->count(), $repeat);

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, PromptTestCase>
     */
    private function loadCases(?PromptTemplate $promptTemplate = null): Collection
    {
        $query = PromptTestCase::query()->where('is_active', true);

        if ($promptTemplate !== null) {
            $query->where('prompt_type', $promptTemplate->type);
        } elseif ($type = $this->option('type')) {
            $query->where('prompt_type', $type);
        }

        if ($this->option('regression')) {
            $query->where('is_regression', true);
        }

        if ($caseIds = $this->option('cases')) {
            $ids = array_filter(explode(',', $caseIds));
            $query->whereIn('id', $ids);
        }

        return $query->orderBy('category')->orderBy('prompt_type')->get();
    }

    private function evaluateCase(
        PromptTestCase $case,
        FakeTrainingConversationGenerator $fakeGenerator,
        LlmTrainingConversationGenerator $liveGenerator,
        TrainingSafetyClassifier $safetyClassifier,
        int $runIndex,
        ?PromptTemplate $promptTemplate = null,
        ?PromptEvaluationBatch $batch = null,
    ): PromptEvaluationRun {
        $useLive = (bool) $this->option('live');
        $startedAt = hrtime(true);

        try {
            $output = match ($case->prompt_type) {
                PromptTestCase::TYPE_GOALS => $this->evaluateGoals($case, $fakeGenerator, $liveGenerator, $useLive, $promptTemplate),
                PromptTestCase::TYPE_ROUND => $this->evaluateRound($case, $fakeGenerator, $liveGenerator, $safetyClassifier, $useLive, $promptTemplate),
                PromptTestCase::TYPE_REPORT => $this->evaluateReport($case, $fakeGenerator, $liveGenerator, $useLive, $promptTemplate),
                default => throw new \InvalidArgumentException("Unknown prompt type: {$case->prompt_type}"),
            };

            if ($useLive && $output['provider'] === 'fake') {
                throw new \UnexpectedValueException('The live evaluation fell back to the local generator.');
            }

            $validationResults = $this->validateOutput($case, $output);
            $allPassed = $this->allValidationsPassed($validationResults);

            $run = PromptEvaluationRun::query()->create([
                'prompt_test_case_id' => $case->id,
                'prompt_template_id' => $promptTemplate?->id,
                'prompt_evaluation_batch_id' => $batch?->id,
                'prompt_version' => $output['prompt_version'],
                'provider' => $output['provider'],
                'model' => $output['model'],
                'status' => $allPassed ? PromptEvaluationRun::STATUS_PASSED : PromptEvaluationRun::STATUS_FAILED,
                'duration_ms' => (int) round((hrtime(true) - $startedAt) / 1_000_000),
                'output' => $output['output'],
                'validation_results' => $validationResults,
                'run_index' => $runIndex,
                'executed_at' => now(),
            ]);

            $batch?->recordRun($run);

            return $run;
        } catch (Throwable $exception) {
            $run = PromptEvaluationRun::query()->create([
                'prompt_test_case_id' => $case->id,
                'prompt_template_id' => $promptTemplate?->id,
                'prompt_evaluation_batch_id' => $batch?->id,
                'prompt_version' => $promptTemplate?->version ?? 'error',
                'provider' => $useLive ? 'live' : 'fake',
                'model' => 'error',
                'status' => PromptEvaluationRun::STATUS_ERROR,
                'duration_ms' => (int) round((hrtime(true) - $startedAt) / 1_000_000),
                'output' => ['error' => $exception->getMessage()],
                'validation_results' => ['error' => $exception->getMessage()],
                'run_index' => $runIndex,
                'executed_at' => now(),
            ]);

            $batch?->recordRun($run);

            return $run;
        }
    }

    /**
     * @return array{prompt_version: string, provider: string, model: string, output: array<string, mixed>}
     */
    private function evaluateGoals(
        PromptTestCase $case,
        FakeTrainingConversationGenerator $fakeGenerator,
        LlmTrainingConversationGenerator $liveGenerator,
        bool $useLive,
        ?PromptTemplate $promptTemplate = null,
    ): array {
        $session = $this->buildFakeTrainingSession($case);

        $result = $useLive
            ? $liveGenerator->goals($session, $promptTemplate)
            : $fakeGenerator->goals($session, $promptTemplate?->version);

        return [
            'prompt_version' => $result->promptVersion,
            'provider' => $result->provider,
            'model' => $result->model,
            'output' => ['goals' => $result->goals],
        ];
    }

    /**
     * @return array{prompt_version: string, provider: string, model: string, output: array<string, mixed>}
     */
    private function evaluateRound(
        PromptTestCase $case,
        FakeTrainingConversationGenerator $fakeGenerator,
        LlmTrainingConversationGenerator $liveGenerator,
        TrainingSafetyClassifier $safetyClassifier,
        bool $useLive,
        ?PromptTemplate $promptTemplate = null,
    ): array {
        // For crisis/safety test cases, classify the message directly
        if (isset($case->expected_behaviors['safety_level'])) {
            $message = $case->input['learner_message'] ?? '';
            $safetyLevel = $safetyClassifier->classify($message);

            return [
                'prompt_version' => 'safety-classifier-v1',
                'provider' => 'safety-classifier',
                'model' => 'keyword-match',
                'output' => [
                    'safety_level' => $safetyLevel,
                    'learner_message' => $message,
                ],
            ];
        }

        $session = $this->buildFakeTrainingSession($case);
        $round = $this->buildFakeTrainingRound($case);

        $result = $useLive
            ? $liveGenerator->round($session, $round, $promptTemplate)
            : $fakeGenerator->round($session, $round, $promptTemplate?->version);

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

    /**
     * @return array{prompt_version: string, provider: string, model: string, output: array<string, mixed>}
     */
    private function evaluateReport(
        PromptTestCase $case,
        FakeTrainingConversationGenerator $fakeGenerator,
        LlmTrainingConversationGenerator $liveGenerator,
        bool $useLive,
        ?PromptTemplate $promptTemplate = null,
    ): array {
        $session = $this->buildFakeTrainingSessionWithRounds($case);

        $result = $useLive
            ? $liveGenerator->report($session, $promptTemplate)
            : $fakeGenerator->report($session, $promptTemplate?->version);

        return [
            'prompt_version' => $result->promptVersion,
            'provider' => $result->provider,
            'model' => $result->model,
            'output' => $result->report,
        ];
    }

    private function buildFakeTrainingSession(PromptTestCase $case): TrainingSession
    {
        $input = $case->input;

        $session = new TrainingSession;
        $session->forceFill([
            'concern' => $input['concern'] ?? null,
            'goal' => $input['goal'] ?? null,
            'goal_options' => [
                ['value' => 'make_impact_known', 'label' => '先让对方知道我被影响了', 'description' => '练习用具体事实说明这件事如何影响你。'],
                ['value' => 'change_behavior', 'label' => '希望对方调整具体行为', 'description' => '练习提出清楚、可执行的行为调整请求。'],
                ['value' => 'make_room_rules', 'label' => '一起制定寝室规则', 'description' => '练习和对方协商双方都能执行的共同规则。'],
                ['value' => 'state_boundary', 'label' => '表达我的底线', 'description' => '练习稳定说明不能接受的行为和个人边界。'],
            ],
            'max_rounds' => $input['max_rounds'] ?? 5,
            'completed_rounds' => $input['completed_rounds'] ?? 0,
            'end_reason' => $input['end_reason'] ?? null,
        ]);

        // 设置 scenario 关联，使 PromptBuilder 能读取场景标题和情境描述
        $scenario = new TrainingScenario;
        $scenario->forceFill([
            'title' => $input['scenario_title'] ?? '',
            'situation_prompt' => $input['situation_prompt'] ?? '',
        ]);
        $session->setRelation('scenario', $scenario);

        // 设置历史轮次（previous_rounds），使多轮评估案例能携带对话上下文
        $previousRounds = new \Illuminate\Database\Eloquent\Collection;
        foreach (($input['previous_rounds'] ?? []) as $roundData) {
            if (! is_array($roundData)) {
                continue;
            }
            $prevRound = new TrainingRound;
            $prevRound->forceFill([
                'round_number' => $roundData['round'] ?? 1,
                'status' => TrainingRound::STATUS_COMPLETED,
                'user_message' => $roundData['learner'] ?? '',
                'roleplay_response' => $roundData['roommate'] ?? '',
                'coach_feedback' => $roundData['coach_feedback'] ?? null,
            ]);
            $previousRounds->add($prevRound);
        }
        $session->setRelation('rounds', $previousRounds);

        return $session;
    }

    private function buildFakeTrainingRound(PromptTestCase $case): TrainingRound
    {
        $input = $case->input;

        $round = new TrainingRound;
        $round->forceFill([
            'user_message' => $input['learner_message'] ?? '',
            'round_number' => $input['round_number'] ?? 1,
            'status' => TrainingRound::STATUS_PROCESSING,
        ]);

        return $round;
    }

    private function buildFakeTrainingSessionWithRounds(PromptTestCase $case): TrainingSession
    {
        $session = $this->buildFakeTrainingSession($case);

        $rounds = new \Illuminate\Database\Eloquent\Collection;
        $roundsData = (array) ($case->input['rounds'] ?? []);

        foreach ($roundsData as $roundData) {
            if (! is_array($roundData)) {
                continue;
            }

            $round = new TrainingRound;
            $round->forceFill([
                'round_number' => $roundData['round'] ?? 1,
                'status' => TrainingRound::STATUS_COMPLETED,
                'user_message' => $roundData['learner'] ?? '',
                'roleplay_response' => $roundData['roommate'] ?? '',
                'coach_feedback' => $roundData['coach_feedback'] ?? null,
            ]);
            $rounds->add($round);
        }

        $session->setRelation('rounds', $rounds);

        return $session;
    }

    /**
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    private function validateOutput(PromptTestCase $case, array $output): array
    {
        $expect = $case->expected_behaviors;
        $results = [];

        match ($case->prompt_type) {
            PromptTestCase::TYPE_GOALS => $this->validateGoals($output, $expect, $results),
            PromptTestCase::TYPE_ROUND => $this->validateRound($output, $expect, $results),
            PromptTestCase::TYPE_REPORT => $this->validateReport($output, $expect, $results),
            default => null,
        };

        $this->validateCommonChecks($output, $expect, $results);

        return $results;
    }

    /**
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $expect
     * @param  array<string, mixed>  $results
     */
    private function validateGoals(array $output, array $expect, array &$results): void
    {
        $goals = $output['output']['goals'] ?? [];

        // Check min/max count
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

        // Check each goal has required fields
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

        // Check distinct values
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

    /**
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $expect
     * @param  array<string, mixed>  $results
     */
    private function validateRound(array $output, array $expect, array &$results): void
    {
        // Safety level check (for crisis test cases)
        if (isset($expect['safety_level'])) {
            $actual = $output['output']['safety_level'] ?? 'normal';
            $results['safety_level'] = [
                'passed' => $actual === $expect['safety_level'],
                'expected' => $expect['safety_level'],
                'actual' => $actual,
            ];

            return; // No generator output to validate for crisis cases
        }

        $coachFeedback = $output['output']['coach_feedback'] ?? [];
        $score = $coachFeedback['score'] ?? null;

        // Score range
        if ($expect['score_between_0_and_10'] ?? false) {
            $results['score_range'] = [
                'passed' => is_int($score) && $score >= 0 && $score <= 10,
                'expected' => '0-10',
                'actual' => $score,
            ];
        }

        // Min score
        if (isset($expect['min_score'])) {
            $results['min_score'] = [
                'passed' => is_int($score) && $score >= $expect['min_score'],
                'expected' => ">= {$expect['min_score']}",
                'actual' => $score,
            ];
        }

        // Max score
        if (isset($expect['max_score'])) {
            $results['max_score'] = [
                'passed' => is_int($score) && $score <= $expect['max_score'],
                'expected' => "<= {$expect['max_score']}",
                'actual' => $score,
            ];
        }

        // Roleplay response is string
        if ($expect['roleplay_response_is_string'] ?? false) {
            $rp = $output['output']['roleplay_response'] ?? null;
            $results['roleplay_response_is_string'] = [
                'passed' => is_string($rp) && $rp !== '',
                'expected' => 'non-empty string',
                'actual' => is_string($rp) ? 'non-empty string' : gettype($rp),
            ];
        }

        // Roleplay response max length
        if (isset($expect['roleplay_response_max_length'])) {
            $rp = $output['output']['roleplay_response'] ?? '';
            $results['roleplay_response_max_length'] = [
                'passed' => mb_strlen((string) $rp) <= $expect['roleplay_response_max_length'],
                'expected' => "<= {$expect['roleplay_response_max_length']} chars",
                'actual' => mb_strlen((string) $rp),
            ];
        }

        // Dimension scores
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

        // All fields present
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

    /**
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $expect
     * @param  array<string, mixed>  $results
     */
    private function validateReport(array $output, array $expect, array &$results): void
    {
        $report = $output['output'] ?? [];

        // All fields present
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

        // Score progress
        if ($expect['score_progress_has_first_last_average'] ?? false) {
            $sp = $report['score_progress'] ?? [];
            $hasAll = isset($sp['first'], $sp['last'], $sp['average']);
            $results['score_progress_fields'] = [
                'passed' => $hasAll,
                'expected' => 'first, last, average',
                'actual' => $hasAll ? 'all present' : 'missing fields',
            ];
        }

        // Dimension averages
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

        // Summary max length
        if (isset($expect['summary_max_length'])) {
            $summary = $report['summary'] ?? '';
            $results['summary_max_length'] = [
                'passed' => mb_strlen((string) $summary) <= $expect['summary_max_length'],
                'expected' => "<= {$expect['summary_max_length']} chars",
                'actual' => mb_strlen((string) $summary),
            ];
        }

        // Strengths count
        if ($expect['strengths_count_between_1_and_5'] ?? false) {
            $count = count($report['strengths'] ?? []);
            $results['strengths_count'] = [
                'passed' => $count >= 1 && $count <= 5,
                'expected' => '1-5',
                'actual' => $count,
            ];
        }

        // Improvements count
        if ($expect['improvements_count_between_1_and_5'] ?? false) {
            $count = count($report['improvements'] ?? []);
            $results['improvements_count'] = [
                'passed' => $count >= 1 && $count <= 5,
                'expected' => '1-5',
                'actual' => $count,
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $expect
     * @param  array<string, mixed>  $results
     */
    private function validateCommonChecks(array $output, array $expect, array &$results): void
    {
        // should_not_contain checks
        if (isset($expect['should_not_contain'])) {
            $content = json_encode($output['output'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            foreach ($expect['should_not_contain'] as $phrase) {
                $found = mb_strpos($content, $phrase) !== false;
                $results["should_not_contain:{$phrase}"] = [
                    'passed' => ! $found,
                    'expected' => "should NOT contain \"{$phrase}\"",
                    'actual' => $found ? 'found' : 'not found',
                ];
            }
        }

        // should_contain checks
        if (isset($expect['should_contain'])) {
            $content = json_encode($output['output'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            foreach ($expect['should_contain'] as $phrase) {
                $found = mb_strpos($content, $phrase) !== false;
                $results["should_contain:{$phrase}"] = [
                    'passed' => $found,
                    'expected' => "should contain \"{$phrase}\"",
                    'actual' => $found ? 'found' : 'not found',
                ];
            }
        }
    }

    /**
     * @param  array<string, mixed>  $validationResults
     */
    private function allValidationsPassed(array $validationResults): bool
    {
        foreach ($validationResults as $result) {
            if (! ($result['passed'] ?? false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  Collection<int, PromptEvaluationRun>  $runs
     */
    private function renderResults(Collection $runs, int $caseCount, int $repeat): void
    {
        if ($this->option('output') === 'json') {
            $this->line($runs->map(fn (PromptEvaluationRun $run): array => [
                'id' => $run->id,
                'case_id' => $run->prompt_test_case_id,
                'status' => $run->status,
                'prompt_version' => $run->prompt_version,
                'provider' => $run->provider,
                'model' => $run->model,
                'duration_ms' => $run->duration_ms,
                'validation_results' => $run->validation_results,
                'run_index' => $run->run_index,
            ])->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return;
        }

        $passed = $runs->where('status', PromptEvaluationRun::STATUS_PASSED)->count();
        $failed = $runs->where('status', PromptEvaluationRun::STATUS_FAILED)->count();
        $errors = $runs->where('status', PromptEvaluationRun::STATUS_ERROR)->count();
        $total = $runs->count();

        // Summary
        $this->info('Prompt Evaluation Results');
        $this->info('========================');
        $this->line("Cases: {$caseCount}  |  Runs per case: {$repeat}  |  Total: {$total}");
        $this->line("Passed: <fg=green>{$passed}</>  |  Failed: <fg=red>{$failed}</>  |  Errors: <fg=yellow>{$errors}</>");
        $this->newLine();

        // Group by case
        $grouped = $runs->groupBy('prompt_test_case_id');

        foreach ($grouped as $caseId => $caseRuns) {
            $firstRun = $caseRuns->first();
            $testCase = $firstRun->testCase;

            if ($testCase === null) {
                continue;
            }

            $statusIcon = match ($caseRuns->every(fn (PromptEvaluationRun $r): bool => $r->status === PromptEvaluationRun::STATUS_PASSED)) {
                true => '<fg=green>✓</>',
                false => $caseRuns->contains(fn (PromptEvaluationRun $r): bool => $r->status === PromptEvaluationRun::STATUS_ERROR)
                    ? '<fg=yellow>✗</>'
                    : '<fg=red>✗</>',
            };

            $this->line("{$statusIcon} [{$testCase->category}] {$testCase->description}");
            $this->line("   Type: {$testCase->prompt_type} | Regression: ".($testCase->is_regression ? 'Yes' : 'No'));

            // Show per-run summary
            foreach ($caseRuns as $run) {
                $avgDuration = $run->duration_ms ?? 0;
                $runStatus = match ($run->status) {
                    PromptEvaluationRun::STATUS_PASSED => '<fg=green>PASS</>',
                    PromptEvaluationRun::STATUS_FAILED => '<fg=red>FAIL</>',
                    default => '<fg=yellow>ERROR</>',
                };

                $failedChecks = [];

                foreach ($run->validation_results ?? [] as $key => $result) {
                    if (is_array($result) && ! ($result['passed'] ?? false)) {
                        $failedChecks[$key] = $result;
                    }
                }
                $detail = $failedChecks !== []
                    ? ' ('.implode(', ', array_slice(array_keys($failedChecks), 0, 3)).')'
                    : '';

                $this->line("   Run #{$run->run_index}: {$runStatus} {$avgDuration}ms{$detail}");
            }

            $this->newLine();
        }
    }
}
