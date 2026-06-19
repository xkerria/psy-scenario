<?php

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\LlmCall;
use App\Models\LlmProvider;
use App\Models\TrainingSession;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function llmTrainingPayload(): array
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->orderBy('sort_order')->firstOrFail();

    return [
        'scenario_id' => $scenario->id,
        'concern' => 'hard_to_start',
        'goal' => 'find_compromise',
        'original_response' => '你每天晚上都这么吵，我真的受不了了。',
        'consent_accepted' => '1',
    ];
}

/**
 * @return array<string, mixed>
 */
function validLlmFeedback(): array
{
    return [
        'strength' => '你已经清楚表达了自己受到影响。',
        'improvement' => '“每天”和“受不了”容易让对方感到被概括和指责，可以换成具体时间与行为。',
        'rewrite_hint' => '先描述最近几晚的声音和睡眠影响，再提出十二点后的具体音量约定。',
        'suggested_response' => '这几天十二点以后语音和键盘声比较明显，我会很难入睡。我们能不能十二点以后降低音量？',
        'next_step' => '如果对方没有立即同意，可以先了解他的作息，再协商耳机、打字或通话地点。',
        'dimensions' => [
            'fact_description' => 1,
            'emotion_expression' => 2,
            'specific_request' => 0,
            'tone_stability' => 1,
            'boundary_expression' => 2,
        ],
    ];
}

test('default OpenAI-compatible provider generates real training feedback', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.deepseek.com/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => json_encode(validLlmFeedback(), JSON_UNESCAPED_UNICODE)]],
            ],
            'usage' => [
                'prompt_tokens' => 420,
                'completion_tokens' => 260,
            ],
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

    $this->post(route('training.sessions.store'), llmTrainingPayload())
        ->assertRedirect();

    $trainingSession = TrainingSession::query()->firstOrFail();

    expect($trainingSession->feedback_provider)->toBe(LlmProvider::PROVIDER_DEEPSEEK)
        ->and($trainingSession->feedback_model)->toBe('deepseek-v4-flash')
        ->and($trainingSession->prompt_version)->toBe('dorm-feedback-v2')
        ->and($trainingSession->feedback['suggested_response'])->toContain('十二点以后')
        ->and($trainingSession->feedback['dimensions']['specific_request'])->toBe(0);

    $llmCall = LlmCall::query()->firstOrFail();

    expect($llmCall->status)->toBe(LlmCall::STATUS_SUCCEEDED)
        ->and($llmCall->provider)->toBe(LlmProvider::PROVIDER_DEEPSEEK)
        ->and($llmCall->input_tokens)->toBe(420)
        ->and($llmCall->output_tokens)->toBe(260)
        ->and($llmCall->error_type)->toBeNull();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.deepseek.com/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer deepseek-secret')
        && $request['model'] === 'deepseek-v4-flash'
        && str_contains($request['messages'][0]['content'], '沟通技能训练教练')
        && str_contains($request['messages'][1]['content'], '不知道怎么开口'));
});

test('Anthropic provider uses the Messages API protocol', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.anthropic.com/v1/messages' => Http::response([
            'content' => [
                ['type' => 'text', 'text' => json_encode(validLlmFeedback(), JSON_UNESCAPED_UNICODE)],
            ],
            'usage' => [
                'input_tokens' => 400,
                'output_tokens' => 250,
            ],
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

    $this->post(route('training.sessions.store'), llmTrainingPayload())
        ->assertRedirect();

    expect(TrainingSession::query()->firstOrFail()->feedback_provider)
        ->toBe(LlmProvider::PROVIDER_ANTHROPIC);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.anthropic.com/v1/messages'
        && $request->hasHeader('x-api-key', 'anthropic-secret')
        && $request->hasHeader('anthropic-version', '2023-06-01')
        && $request['model'] === 'claude-sonnet-4-6'
        && is_string($request['system']));
});

test('invalid LLM output falls back without breaking the training flow', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.deepseek.com/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'This is not valid JSON.']],
            ],
        ]),
    ]);

    app(EnsureDefaultLlmProviders::class)();
    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_DEEPSEEK)
        ->firstOrFail();
    $provider->forceFill(['api_key' => 'deepseek-secret'])->save();
    $provider->markAsDefault();

    $this->post(route('training.sessions.store'), llmTrainingPayload())
        ->assertRedirect();

    $trainingSession = TrainingSession::query()->firstOrFail();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_FEEDBACK_READY)
        ->and($trainingSession->feedback_provider)->toBe('fake-fallback')
        ->and($trainingSession->feedback['source_notice'])->toContain('AI 服务暂时不可用')
        ->and($trainingSession->feedback['suggested_response'])->not->toBeEmpty();

    expect(LlmCall::query()->firstOrFail()->status)->toBe(LlmCall::STATUS_FAILED);
});
