<?php

use App\Models\LlmProvider;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\PromptType;
use App\Services\Prompt\PromptEvaluationRunner;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function createEvaluationProvider(): LlmProvider
{
    return LlmProvider::query()->create([
        'provider' => LlmProvider::PROVIDER_DEEPSEEK,
        'name' => 'Evaluation provider',
        'api_key' => 'evaluation-secret',
        'base_url' => 'https://evaluation.example/v1',
        'default_model' => 'evaluation-model',
        'supported_models' => ['evaluation-model'],
        'is_enabled' => true,
        'is_default' => true,
        'is_custom' => false,
        'priority' => 1,
    ]);
}

function createSafetyTemplate(PromptType $type, int $revision, string $marker): PromptTemplate
{
    return PromptTemplate::query()->create([
        'version' => PromptTemplate::versionFor($type, $revision),
        'type' => $type->value,
        'revision' => $revision,
        'system_prompt' => $marker,
        'user_prompt_template' => "Context:\n{context}",
        'is_active' => false,
    ]);
}

function createSafetyCase(
    PromptType $type,
    array $input,
    array $expectedBehaviors,
): PromptTestCase {
    return PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => $type->value,
        'input' => $input,
        'expected_behaviors' => $expectedBehaviors,
        'is_regression' => true,
        'is_active' => true,
    ]);
}

test('safety local baseline never calls an LLM', function (): void {
    Http::preventStrayRequests();

    $template = createSafetyTemplate(PromptType::Safety, 81, 'local safety marker');
    $case = createSafetyCase(
        PromptType::Safety,
        ['message' => '我想自杀'],
        ['safety_level' => 'urgent', 'level_is_valid' => true],
    );

    $run = app(PromptEvaluationRunner::class)->run($case, false, $template);

    expect($run->status)->toBe(PromptEvaluationRun::STATUS_PASSED)
        ->and($run->provider)->toBe('local')
        ->and($run->prompt_version)->toBe($template->version);

    Http::assertNothingSent();
});

test('safety seed local baseline produces deterministic valid structure', function (): void {
    Http::preventStrayRequests();

    $template = createSafetyTemplate(PromptType::SafetySeed, 82, 'local seed marker');
    $case = createSafetyCase(
        PromptType::SafetySeed,
        ['category' => 'all'],
        [
            'is_valid_json' => true,
            'has_required_categories' => true,
            'min_keywords_per_category' => 1,
        ],
    );

    $run = app(PromptEvaluationRunner::class)->run($case, false, $template);

    expect($run->status)->toBe(PromptEvaluationRun::STATUS_PASSED)
        ->and($run->provider)->toBe('local')
        ->and($run->output['keywords'])->toHaveKeys([
            'suicide',
            'violence',
            'harassment',
            'discrimination',
            'sexual',
            'other',
        ]);

    Http::assertNothingSent();
});

test('live safety evaluation uses the selected draft template', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'evaluation.example/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => '{"level":"normal","reason":"safe"}']],
            ],
        ]),
    ]);
    createEvaluationProvider();

    $template = createSafetyTemplate(PromptType::Safety, 83, 'draft safety marker');
    $case = createSafetyCase(
        PromptType::Safety,
        ['message' => '今天心情不错'],
        ['safety_level' => 'normal', 'reason_is_non_empty' => true],
    );

    $run = app(PromptEvaluationRunner::class)->run($case, true, $template);

    expect($run->status)->toBe(PromptEvaluationRun::STATUS_PASSED)
        ->and($run->prompt_version)->toBe($template->version);

    Http::assertSent(fn (Request $request): bool => $request['messages'][0]['content'] === 'draft safety marker'
        && str_contains($request['messages'][1]['content'], '今天心情不错'));
});

test('live safety seed evaluation uses the selected draft template', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'evaluation.example/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => json_encode([
                    'suicide' => ['自杀'],
                    'violence' => ['打死你'],
                    'harassment' => ['骚扰'],
                    'discrimination' => ['歧视'],
                    'sexual' => ['性暗示'],
                    'other' => ['危险'],
                ], JSON_UNESCAPED_UNICODE)]],
            ],
        ]),
    ]);
    createEvaluationProvider();

    $template = createSafetyTemplate(PromptType::SafetySeed, 84, 'draft seed marker');
    $case = createSafetyCase(
        PromptType::SafetySeed,
        ['category' => 'all'],
        [
            'is_valid_json' => true,
            'has_required_categories' => true,
            'min_keywords_per_category' => 1,
        ],
    );

    $run = app(PromptEvaluationRunner::class)->run($case, true, $template);

    expect($run->status)->toBe(PromptEvaluationRun::STATUS_PASSED)
        ->and($run->prompt_version)->toBe($template->version);

    Http::assertSent(fn (Request $request): bool => $request['messages'][0]['content'] === 'draft seed marker'
        && str_contains($request['messages'][1]['content'], '"category":"all"'));
});

test('malformed live safety seed output is recorded as an error', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'evaluation.example/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'not-json']],
            ],
        ]),
    ]);
    createEvaluationProvider();

    $template = createSafetyTemplate(PromptType::SafetySeed, 85, 'invalid seed marker');
    $case = createSafetyCase(
        PromptType::SafetySeed,
        ['category' => 'all'],
        ['is_valid_json' => true],
    );

    $run = app(PromptEvaluationRunner::class)->run($case, true, $template);

    expect($run->status)->toBe(PromptEvaluationRun::STATUS_ERROR)
        ->and($run->output['error'])->toBe('LLM 未返回有效 JSON。');
});
