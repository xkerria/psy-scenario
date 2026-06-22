<?php

use App\Data\Llm\LlmChatRequest;
use App\Exceptions\LlmBudgetExceededException;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Services\Llm\LlmClientManager;
use Illuminate\Support\Facades\Http;

function createBudgetTestProvider(): LlmProvider
{
    return LlmProvider::query()->create([
        'provider' => LlmProvider::PROVIDER_OPENAI,
        'name' => 'Budget Test',
        'api_key' => 'test-key',
        'base_url' => 'https://api.example.com',
        'default_model' => 'test-model',
        'supported_models' => ['test-model'],
        'is_enabled' => true,
        'is_default' => true,
        'is_custom' => true,
        'priority' => 1,
    ]);
}

test('all llm manager calls are written to the global token ledger', function () {
    config()->set('llm.monthly_token_budget', 10000);
    $provider = createBudgetTestProvider();
    Http::fake([
        'https://api.example.com/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => '测试回复']],
            ],
            'usage' => [
                'prompt_tokens' => 120,
                'completion_tokens' => 30,
            ],
        ]),
    ]);

    app(LlmClientManager::class)->complete($provider, new LlmChatRequest(
        systemPrompt: '系统提示',
        userPrompt: '用户提示',
        maxTokens: 100,
        promptVersion: 'budget-test-v1',
    ));

    $ledger = LlmUsageLedger::query()->sole();

    expect($ledger->status)->toBe(LlmUsageLedger::STATUS_SUCCEEDED)
        ->and($ledger->input_tokens)->toBe(120)
        ->and($ledger->output_tokens)->toBe(30)
        ->and($ledger->charged_tokens)->toBe(150)
        ->and($ledger->prompt_version)->toBe('budget-test-v1');
});

test('global monthly token budget stops requests before contacting the provider', function () {
    config()->set('llm.monthly_token_budget', 100);
    $provider = createBudgetTestProvider();
    LlmUsageLedger::factory()->create([
        'charged_tokens' => 100,
    ]);
    Http::preventStrayRequests();

    expect(fn () => app(LlmClientManager::class)->complete(
        $provider,
        new LlmChatRequest(
            systemPrompt: '系统提示',
            userPrompt: '用户提示',
            maxTokens: 20,
        ),
    ))->toThrow(LlmBudgetExceededException::class);

    Http::assertNothingSent();
});
