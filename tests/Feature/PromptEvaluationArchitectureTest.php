<?php

use App\Jobs\RunPromptEvaluationCase;
use App\Models\PromptEvaluationBatch;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\PromptType;
use App\Services\Prompt\PromptEvaluationRunner;
use App\Services\Prompt\PromptTypeEvaluatorRegistry;

test('every prompt type has exactly one registered evaluator', function (): void {
    $registry = app(PromptTypeEvaluatorRegistry::class);

    foreach (PromptType::cases() as $type) {
        expect($registry->for($type)->type())->toBe($type);
    }
});

test('registry rejects an incomplete evaluator set', function (): void {
    expect(fn (): PromptTypeEvaluatorRegistry => new PromptTypeEvaluatorRegistry([]))
        ->toThrow(LogicException::class, 'Prompt evaluator registry is incomplete');
});

test('prompt type owns labels and version metadata', function (): void {
    expect(PromptType::values())->toBe([
        'goals',
        'round',
        'report',
        'safety',
        'safety_seed',
    ])->and(PromptType::SafetySeed->label())->toBe('安全关键词生成')
        ->and(PromptType::Round->fallbackVersion())->toBe('dorm-roleplay-v1')
        ->and(PromptTemplate::versionFor(PromptType::SafetySeed, 3))->toBe('safety-seed-v3');
});

test('evaluation jobs call the runner directly and complete their batch', function (): void {
    $template = PromptTemplate::query()->create([
        'version' => 'safety-seed-v91',
        'type' => PromptType::SafetySeed->value,
        'revision' => 91,
        'system_prompt' => 'Generate safety keywords.',
        'user_prompt_template' => "Context:\n{context}",
        'is_active' => false,
    ]);
    $case = PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptType::SafetySeed->value,
        'input' => ['category' => 'all'],
        'expected_behaviors' => [
            'is_valid_json' => true,
            'has_required_categories' => true,
            'min_keywords_per_category' => 1,
        ],
        'is_regression' => true,
        'is_active' => true,
    ]);
    $batch = PromptEvaluationBatch::query()->create([
        'prompt_template_id' => $template->id,
        'mode' => PromptEvaluationBatch::MODE_FAKE,
        'scope' => PromptEvaluationBatch::SCOPE_ALL,
        'status' => PromptEvaluationBatch::STATUS_PENDING,
        'total_cases' => 1,
    ]);

    (new RunPromptEvaluationCase($batch->id, $case->id))
        ->handle(app(PromptEvaluationRunner::class));

    app(PromptEvaluationRunner::class)->run(
        case: $case,
        useLive: false,
        promptTemplate: $template,
        batch: $batch,
    );

    expect($batch->refresh()->status)->toBe(PromptEvaluationBatch::STATUS_COMPLETED)
        ->and($batch->passed_cases)->toBe(1)
        ->and($batch->runs()->count())->toBe(1)
        ->and($batch->runs()->firstOrFail()->provider)->toBe('local');
});
