<?php

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\LlmCall;
use App\Models\LlmProvider;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Services\Training\LlmTrainingConversationGenerator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function createLlmConversationSession(): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'llm-test-token'),
        'status' => TrainingSession::STATUS_GENERATING_GOALS,
        'concern' => 'hard_to_start',
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ])->load('scenario');
}

/**
 * @return array<string, mixed>
 */
function validRoundResponse(): array
{
    return [
        'roleplay_response' => '我之前没有意识到影响这么大，你希望怎么约定？',
        'coach_feedback' => [
            'score' => 8,
            'strength' => '你说明了具体影响。',
            'improvement' => '请求还可以更明确。',
            'next_hint' => '给出具体时间和音量约定。',
            'dimensions' => [
                'fact_description' => 2,
                'emotion_expression' => 2,
                'specific_request' => 2,
                'tone_stability' => 3,
                'boundary_expression' => 2,
            ],
        ],
    ];
}

test('OpenAI-compatible provider generates contextual goal options', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.deepseek.com/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => json_encode([
                    'goals' => [
                        ['value' => 'impact', 'label' => '说明影响', 'description' => '说明噪音如何影响睡眠。'],
                        ['value' => 'request', 'label' => '提出请求', 'description' => '提出十二点后的音量约定。'],
                        ['value' => 'rules', 'label' => '协商规则', 'description' => '共同确定寝室安静时间。'],
                        ['value' => 'boundary', 'label' => '表达边界', 'description' => '说明无法继续接受的情况。'],
                    ],
                ], JSON_UNESCAPED_UNICODE)]],
            ],
            'usage' => ['prompt_tokens' => 300, 'completion_tokens' => 160],
        ]),
    ]);

    app(EnsureDefaultLlmProviders::class)();
    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_DEEPSEEK)
        ->firstOrFail();
    $provider->forceFill([
        'api_key' => 'deepseek-secret',
        'default_model' => 'deepseek-v4-flash',
    ])->save();
    $provider->markAsDefault();

    $result = app(LlmTrainingConversationGenerator::class)
        ->goals(createLlmConversationSession());

    expect($result->provider)->toBe(LlmProvider::PROVIDER_DEEPSEEK)
        ->and($result->goals)->toHaveCount(4)
        ->and($result->goals[0]['label'])->toBe('说明影响');

    expect(LlmCall::query()->firstOrFail()->status)->toBe(LlmCall::STATUS_SUCCEEDED);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.deepseek.com/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer deepseek-secret')
        && str_contains($request['messages'][0]['content'], '设计 4 个')
        && str_contains($request['messages'][1]['content'], '不知道怎么开口'));
});

test('Anthropic provider generates a roleplay response and coach score', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.anthropic.com/v1/messages' => Http::response([
            'content' => [
                ['type' => 'text', 'text' => json_encode(validRoundResponse(), JSON_UNESCAPED_UNICODE)],
            ],
            'usage' => ['input_tokens' => 400, 'output_tokens' => 220],
        ]),
    ]);

    app(EnsureDefaultLlmProviders::class)();
    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_ANTHROPIC)
        ->firstOrFail();
    $provider->forceFill([
        'api_key' => 'anthropic-secret',
        'default_model' => 'claude-sonnet-4-6',
    ])->save();
    $provider->markAsDefault();

    $trainingSession = createLlmConversationSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_ROUND_PROCESSING,
        'goal' => 'request',
        'goal_options' => [
            ['value' => 'request', 'label' => '提出具体请求', 'description' => '练习提出请求'],
        ],
    ])->save();
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_PROCESSING,
        'user_message' => '这几天晚上声音比较大，我很难入睡。',
    ]);

    $result = app(LlmTrainingConversationGenerator::class)
        ->round($trainingSession->load(['scenario', 'rounds']), $round);

    expect($result->provider)->toBe(LlmProvider::PROVIDER_ANTHROPIC)
        ->and($result->coachFeedback['score'])->toBe(8)
        ->and($result->roleplayResponse)->toContain('希望');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.anthropic.com/v1/messages'
        && $request->hasHeader('x-api-key', 'anthropic-secret')
        && $request['model'] === 'claude-sonnet-4-6');
});

test('invalid LLM output falls back without exposing raw content', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.deepseek.com/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'invalid output containing learner text']],
            ],
        ]),
    ]);

    app(EnsureDefaultLlmProviders::class)();
    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_DEEPSEEK)
        ->firstOrFail();
    $provider->forceFill(['api_key' => 'deepseek-secret'])->save();
    $provider->markAsDefault();

    $result = app(LlmTrainingConversationGenerator::class)
        ->goals(createLlmConversationSession());

    expect($result->provider)->toBe('fake')
        ->and($result->goals)->toHaveCount(4);

    expect(LlmCall::query()->firstOrFail()->status)->toBe(LlmCall::STATUS_FAILED);
});
