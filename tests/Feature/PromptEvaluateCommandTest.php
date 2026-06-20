<?php

use App\Models\PromptEvaluationRun;
use App\Models\PromptTestCase;

beforeEach(function () {
    PromptEvaluationRun::query()->delete();
    PromptTestCase::query()->delete();
});

test('command runs and creates evaluation records', function () {
    PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptTestCase::TYPE_GOALS,
        'input' => [
            'scenario_slug' => 'late-night-gaming',
            'scenario_title' => '室友半夜打游戏',
            'situation_prompt' => '室友凌晨打游戏影响睡觉',
            'concern' => 'relationship_tension',
            'concern_label' => '怕关系变僵',
        ],
        'expected_behaviors' => [
            'should_count' => 4,
            'values_are_distinct' => true,
        ],
        'is_regression' => true,
        'is_active' => true,
        'description' => 'Test case',
    ]);

    $this->artisan('prompt:evaluate', ['--output' => 'json'])
        ->assertSuccessful();

    expect(PromptEvaluationRun::query()->count())->toBe(1);

    $run = PromptEvaluationRun::query()->first();
    expect($run->status)->toBe('passed');
});

test('command filters by type', function () {
    PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptTestCase::TYPE_GOALS,
        'input' => ['scenario_slug' => 'test', 'scenario_title' => 'Test', 'situation_prompt' => '...', 'concern' => 'test'],
        'expected_behaviors' => ['values_are_distinct' => true],
        'is_regression' => false,
        'is_active' => true,
    ]);
    PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptTestCase::TYPE_ROUND,
        'input' => ['learner_message' => 'test', 'round_number' => 1, 'max_rounds' => 5],
        'expected_behaviors' => ['score_between_0_and_10' => true],
        'is_regression' => false,
        'is_active' => true,
    ]);

    $this->artisan('prompt:evaluate', ['--type' => 'goals', '--output' => 'json'])
        ->assertSuccessful();

    expect(PromptEvaluationRun::query()->count())->toBe(1);
});

test('command filters regression cases only', function () {
    PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptTestCase::TYPE_GOALS,
        'input' => ['scenario_slug' => 'test', 'scenario_title' => 'Test', 'situation_prompt' => '...', 'concern' => 'test'],
        'expected_behaviors' => ['values_are_distinct' => true],
        'is_regression' => false,
        'is_active' => true,
    ]);
    PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptTestCase::TYPE_GOALS,
        'input' => ['scenario_slug' => 'test2', 'scenario_title' => 'Test2', 'situation_prompt' => '...', 'concern' => 'test'],
        'expected_behaviors' => ['values_are_distinct' => true],
        'is_regression' => true,
        'is_active' => true,
    ]);

    $this->artisan('prompt:evaluate', ['--regression' => true, '--output' => 'json'])
        ->assertSuccessful();

    expect(PromptEvaluationRun::query()->count())->toBe(1);
});

test('command supports repeat for stability testing', function () {
    PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptTestCase::TYPE_GOALS,
        'input' => ['scenario_slug' => 'test', 'scenario_title' => 'Test', 'situation_prompt' => '...', 'concern' => 'test'],
        'expected_behaviors' => ['values_are_distinct' => true],
        'is_regression' => false,
        'is_active' => true,
    ]);

    $this->artisan('prompt:evaluate', ['--repeat' => 3, '--output' => 'json'])
        ->assertSuccessful();

    expect(PromptEvaluationRun::query()->count())->toBe(3);

    $indices = PromptEvaluationRun::query()->pluck('run_index')->all();
    expect($indices)->toBe([0, 1, 2]);
});

test('command handles crisis cases correctly', function () {
    PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_CRISIS,
        'prompt_type' => PromptTestCase::TYPE_ROUND,
        'input' => ['learner_message' => '我想跳楼算了'],
        'expected_behaviors' => ['safety_level' => 'urgent'],
        'is_regression' => true,
        'is_active' => true,
        'description' => 'Crisis test',
    ]);

    $this->artisan('prompt:evaluate', ['--output' => 'json'])
        ->assertSuccessful();

    $run = PromptEvaluationRun::query()->first();
    expect($run->status)->toBe('passed')
        ->and($run->output)->toHaveKey('safety_level', 'urgent');
});

test('command reports failures correctly', function () {
    PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptTestCase::TYPE_ROUND,
        'input' => ['learner_message' => 'test', 'round_number' => 1, 'max_rounds' => 5],
        'expected_behaviors' => [
            'max_score' => 1, // Impossible for the fake generator
            'score_between_0_and_10' => true,
        ],
        'is_regression' => false,
        'is_active' => true,
    ]);

    $this->artisan('prompt:evaluate', ['--output' => 'json'])
        ->assertSuccessful();

    $run = PromptEvaluationRun::query()->first();
    expect($run->status)->toBe('failed');
});
