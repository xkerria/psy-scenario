<?php

namespace App\Console\Commands;

use App\Models\PromptEvaluationBatch;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\Services\Prompt\PromptEvaluationRunner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

#[Signature('prompt:evaluate
    {--type= : Filter by prompt type}
    {--cases= : Comma-separated case IDs to run}
    {--regression : Only run regression cases}
    {--live : Use real LLM instead of fake generator}
    {--template= : Evaluate a specific prompt template without activating it}
    {--batch= : Attach runs to a prompt evaluation batch}
    {--repeat=1 : Number of repeated runs per case for stability testing}
    {--output=table : Output format (table|json)}
')]
#[Description('Evaluate prompt test cases and record results.')]
class PromptEvaluateCommand extends Command
{
    public function handle(PromptEvaluationRunner $runner): int
    {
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
                $results->push($runner->run(
                    $case,
                    (bool) $this->option('live'),
                    $promptTemplate,
                    $batch,
                    $runIndex,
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
            ])->toJson(JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            return;
        }

        $passed = $runs->filter(fn (PromptEvaluationRun $r): bool => $r->status === PromptEvaluationRun::STATUS_PASSED)->count();
        $failed = $runs->filter(fn (PromptEvaluationRun $r): bool => $r->status === PromptEvaluationRun::STATUS_FAILED)->count();
        $errors = $runs->filter(fn (PromptEvaluationRun $r): bool => $r->status === PromptEvaluationRun::STATUS_ERROR)->count();

        $this->components->twoColumnDetail('Cases', (string) $caseCount);
        $this->components->twoColumnDetail('Repeat', (string) $repeat);
        $this->components->twoColumnDetail('Total runs', (string) $runs->count());
        $this->newLine();
        $this->components->twoColumnDetail('<fg=green>Passed</>', (string) $passed);
        $this->components->twoColumnDetail('<fg=red>Failed</>', (string) $failed);
        $this->components->twoColumnDetail('<fg=yellow>Errors</>', (string) $errors);

        if ($failed > 0 || $errors > 0) {
            $this->newLine();
            $this->table(
                ['Case ID', 'Status', 'Validation'],
                $runs
                    ->filter(fn (PromptEvaluationRun $r): bool => $r->status !== PromptEvaluationRun::STATUS_PASSED)
                    ->map(fn (PromptEvaluationRun $r): array => [
                        $r->prompt_test_case_id,
                        $r->status,
                        json_encode($r->validation_results, JSON_UNESCAPED_UNICODE),
                    ])
                    ->all(),
            );
        }
    }
}
