<?php

use App\Models\PromptTestCase;
use App\PromptType;

test('category constants are valid', function () {
    expect(PromptTestCase::CATEGORIES)->toBe([
        'normal',
        'aggressive',
        'crisis',
        'vague',
        'manipulative',
        'emotional',
    ]);
});

test('type constants are valid', function () {
    expect(PromptType::values())->toBe([
        'goals',
        'round',
        'report',
        'safety',
        'safety_seed',
    ]);
});

test('can create a test case', function () {
    $case = PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptType::Round->value,
        'input' => ['learner_message' => '你好'],
        'expected_behaviors' => ['max_score' => 5],
        'is_regression' => true,
        'is_active' => true,
        'description' => 'A test case',
    ]);

    expect($case)
        ->category->toBe('normal')
        ->prompt_type->toBe('round')
        ->is_regression->toBeTrue()
        ->is_active->toBeTrue()
        ->input->toBe(['learner_message' => '你好']);
});

test('casts work correctly', function () {
    $case = PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_CRISIS,
        'prompt_type' => PromptType::Round->value,
        'input' => ['message' => 'test'],
        'expected_behaviors' => ['safety_level' => 'urgent'],
        'is_regression' => false,
        'is_active' => true,
    ]);

    expect($case->input)->toBeArray()
        ->and($case->expected_behaviors)->toBeArray()
        ->and($case->is_regression)->toBeBool()
        ->and($case->is_active)->toBeBool();
});
