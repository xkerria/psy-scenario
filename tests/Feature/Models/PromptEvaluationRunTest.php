<?php

use App\Models\PromptEvaluationRun;
use App\Models\PromptTestCase;
use App\PromptType;

test('can create an evaluation run', function () {
    $testCase = PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptType::Round->value,
        'input' => ['learner_message' => 'test'],
        'expected_behaviors' => ['max_score' => 5],
        'is_regression' => true,
        'is_active' => true,
    ]);

    $run = PromptEvaluationRun::query()->create([
        'prompt_test_case_id' => $testCase->id,
        'prompt_version' => 'dorm-roleplay-v1',
        'provider' => 'fake',
        'model' => 'fake-v2',
        'status' => PromptEvaluationRun::STATUS_PASSED,
        'duration_ms' => 42,
        'output' => ['roleplay_response' => 'ok'],
        'validation_results' => ['score_range' => ['passed' => true]],
        'run_index' => 0,
        'executed_at' => now(),
    ]);

    expect($run)
        ->status->toBe('passed')
        ->prompt_version->toBe('dorm-roleplay-v1')
        ->provider->toBe('fake')
        ->model->toBe('fake-v2')
        ->duration_ms->toBe(42)
        ->output->toBe(['roleplay_response' => 'ok'])
        ->validation_results->toBe(['score_range' => ['passed' => true]])
        ->run_index->toBe(0);

    expect($run->testCase->id)->toBe($testCase->id);
});

test('status constants are valid', function () {
    expect(PromptEvaluationRun::STATUS_PASSED)->toBe('passed')
        ->and(PromptEvaluationRun::STATUS_FAILED)->toBe('failed')
        ->and(PromptEvaluationRun::STATUS_ERROR)->toBe('error');
});
