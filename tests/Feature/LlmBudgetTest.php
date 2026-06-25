<?php

use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmUsageContext;
use App\Exceptions\LlmBudgetExceededException;
use App\Exceptions\LlmRealRequestsDisabledException;
use App\Exceptions\LlmRequestFailedException;
use App\Models\LlmBudgetAlert;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSetting;
use App\Models\User;
use App\Services\Llm\LlmBudgetGuard;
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
        'input_token_price_per_million' => 2.000000,
        'output_token_price_per_million' => 8.000000,
        'pricing_currency' => 'USD',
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
        ->and($ledger->prompt_version)->toBe('budget-test-v1')
        ->and($ledger->llm_provider_id)->toBe($provider->id)
        ->and($ledger->duration_ms)->not->toBeNull()
        ->and($ledger->input_token_price_per_million)->toBe('2.000000')
        ->and($ledger->output_token_price_per_million)->toBe('8.000000')
        ->and($ledger->estimated_cost)->toBe('0.000480');
});

test('failed llm manager calls record error diagnostics', function () {
    $provider = createBudgetTestProvider();
    Http::fake([
        'https://api.example.com/chat/completions' => Http::response([
            'error' => ['message' => 'upstream unavailable'],
        ], 503),
    ]);

    expect(fn () => app(LlmClientManager::class)->complete(
        $provider,
        new LlmChatRequest('系统提示', '用户提示', 20),
    ))->toThrow(LlmRequestFailedException::class);

    $ledger = LlmUsageLedger::query()->sole();

    expect($ledger->status)->toBe(LlmUsageLedger::STATUS_FAILED)
        ->and($ledger->error_type)->toBe(LlmRequestFailedException::class)
        ->and($ledger->http_status)->toBe(503)
        ->and($ledger->duration_ms)->not->toBeNull();
});

test('budget guard records threshold alerts when site usage crosses a budget level', function () {
    $provider = createBudgetTestProvider();
    TrainingSetting::current()->update([
        'site_daily_token_budget' => 100,
        'site_monthly_token_budget' => 10000,
    ]);
    LlmUsageLedger::factory()->create([
        'charged_tokens' => 49,
    ]);
    Http::fake([
        'https://api.example.com/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => '测试回复']],
            ],
            'usage' => [
                'prompt_tokens' => 1,
                'completion_tokens' => 1,
            ],
        ]),
    ]);

    app(LlmClientManager::class)->complete($provider, new LlmChatRequest(
        systemPrompt: '系统',
        userPrompt: '用户',
        maxTokens: 1,
    ));

    $alert = LlmBudgetAlert::query()->sole();

    expect($alert->scope)->toBe(LlmBudgetAlert::SCOPE_DAILY)
        ->and($alert->threshold_percent)->toBe(50)
        ->and($alert->budget_tokens)->toBe(100)
        ->and($alert->used_tokens)->toBeGreaterThanOrEqual(50);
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

test('global daily token budget stops requests before contacting the provider', function () {
    config()->set('training.site_daily_token_budget', 100);
    $provider = createBudgetTestProvider();
    TrainingSetting::current()->update(['site_daily_token_budget' => 100]);
    LlmUsageLedger::factory()->create(['charged_tokens' => 100]);
    Http::preventStrayRequests();

    expect(fn () => app(LlmClientManager::class)->complete(
        $provider,
        new LlmChatRequest('系统提示', '用户提示', 20),
    ))->toThrow(LlmBudgetExceededException::class, '全站今日');

    Http::assertNothingSent();
});

test('user token budgets are enforced with attributed reservations', function () {
    $provider = createBudgetTestProvider();
    $user = User::factory()->create();
    TrainingSetting::current()->update([
        'user_daily_token_limit' => 100,
        'user_monthly_token_limit' => 100,
        'site_daily_token_budget' => 10000,
        'site_monthly_token_budget' => 10000,
    ]);
    LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'charged_tokens' => 100,
    ]);
    Http::preventStrayRequests();

    expect(fn () => app(LlmClientManager::class)->complete(
        $provider,
        new LlmChatRequest('系统提示', '用户提示', 20),
        new LlmUsageContext(userId: $user->id, operation: 'training_round'),
    ))->toThrow(LlmBudgetExceededException::class, '用户今日');

    Http::assertNothingSent();
});

test('reservation keys make budget reservations idempotent', function () {
    $provider = createBudgetTestProvider();
    $request = new LlmChatRequest('系统提示', '用户提示', 20);
    $context = new LlmUsageContext(
        operation: 'training_goals',
        reservationKey: 'training-goals:test',
    );
    $guard = app(LlmBudgetGuard::class);

    $first = $guard->reserve($provider, $request, $context);
    $second = $guard->reserve($provider, $request, $context);

    expect($second->is($first))->toBeTrue()
        ->and(LlmUsageLedger::query()->count())->toBe(1);
});

test('fake mode blocks real requests before contacting the provider', function () {
    $provider = createBudgetTestProvider();
    TrainingSetting::current()->update(['llm_mode' => TrainingSetting::LLM_MODE_FAKE]);
    Http::preventStrayRequests();

    expect(fn () => app(LlmClientManager::class)->complete(
        $provider,
        new LlmChatRequest('系统提示', '用户提示', 20),
    ))->toThrow(LlmRealRequestsDisabledException::class);

    expect(LlmUsageLedger::query()->count())->toBe(0);
    Http::assertNothingSent();
});
