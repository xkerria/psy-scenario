<?php

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Models\LlmCall;
use App\Models\LlmProvider;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from llm provider settings', function () {
    $this->get(route('llm-providers.index'))
        ->assertRedirect(route('login'));
});

test('authenticated users can view default llm providers', function () {
    $this->withoutVite();

    $user = User::factory()->administrator()->create();

    $this->actingAs($user)
        ->get(route('llm-providers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('llm-providers/Index')
            ->has('providers', 6)
            ->where('providers.0.provider', LlmProvider::PROVIDER_OPENAI)
            ->where('providers.0.base_url', 'https://api.openai.com/v1')
            ->where('providers.0.default_model', 'gpt-5.5')
            ->where('providers.0.supported_models.0', 'gpt-5.5'),
        );

    expect(LlmProvider::query()->count())->toBe(6);
});

test('provider configuration can be updated with an encrypted api key', function () {
    $user = User::factory()->administrator()->create();
    app(EnsureDefaultLlmProviders::class)();

    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_DEEPSEEK)
        ->firstOrFail();

    $this->actingAs($user)
        ->patch(route('llm-providers.update', $provider), [
            'name' => 'DeepSeek Primary',
            'base_url' => 'https://api.example.test/v1',
            'api_key' => 'sk-test-secret',
            'supported_models' => ['deepseek-test', 'deepseek-fallback'],
            'default_model' => 'deepseek-test',
            'is_enabled' => true,
            'is_default' => false,
            'priority' => 5,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('llm-providers.index'));

    $provider->refresh();
    $rawApiKey = DB::table('llm_providers')
        ->where('id', $provider->id)
        ->value('api_key');

    expect($provider->name)->toBe('DeepSeek Primary')
        ->and($provider->api_key)->toBe('sk-test-secret')
        ->and($provider->supported_models)->toBe(['deepseek-test', 'deepseek-fallback'])
        ->and($provider->default_model)->toBe('deepseek-test')
        ->and($rawApiKey)->not->toBe('sk-test-secret')
        ->and($provider->apiKeyPreview())->toBe('•••• cret');
});

test('blank api key update keeps the existing credential', function () {
    $user = User::factory()->administrator()->create();
    app(EnsureDefaultLlmProviders::class)();

    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_OPENAI)
        ->firstOrFail();
    $provider->update(['api_key' => 'sk-existing-secret']);

    $this->actingAs($user)
        ->patch(route('llm-providers.update', $provider), [
            'name' => 'OpenAI',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => '',
            'supported_models' => ['gpt-5.5', 'gpt-5.4-mini'],
            'default_model' => 'gpt-5.5',
            'is_enabled' => true,
            'is_default' => false,
            'priority' => 10,
        ])
        ->assertSessionHasNoErrors();

    expect($provider->refresh()->api_key)->toBe('sk-existing-secret');
});

test('custom provider can be created and activated', function () {
    $user = User::factory()->administrator()->create();
    app(EnsureDefaultLlmProviders::class)();

    $this->actingAs($user)
        ->post(route('llm-providers.store'), [
            'name' => 'Local Gateway',
            'base_url' => 'https://llm.example.test/v1',
            'api_key' => 'local-secret',
            'supported_models' => ['gateway-fast', 'gateway-reasoner'],
            'default_model' => 'gateway-reasoner',
            'is_default' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('llm-providers.index'));

    $provider = LlmProvider::query()
        ->where('name', 'Local Gateway')
        ->firstOrFail();

    expect($provider->provider)->toStartWith('custom-')
        ->and($provider->base_url)->toBe('https://llm.example.test/v1')
        ->and($provider->api_key)->toBe('local-secret')
        ->and($provider->supported_models)->toBe(['gateway-fast', 'gateway-reasoner'])
        ->and($provider->default_model)->toBe('gateway-reasoner')
        ->and($provider->is_custom)->toBeTrue()
        ->and($provider->is_enabled)->toBeTrue()
        ->and($provider->is_default)->toBeTrue();
});

test('active model must be present in the supported model list', function () {
    $user = User::factory()->administrator()->create();
    app(EnsureDefaultLlmProviders::class)();

    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_OPENAI)
        ->firstOrFail();
    $provider->update(['api_key' => 'sk-existing-secret']);

    $this->actingAs($user)
        ->patch(route('llm-providers.update', $provider), [
            'name' => 'OpenAI',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => '',
            'supported_models' => ['gpt-5.4-mini'],
            'default_model' => 'gpt-5.5',
            'is_enabled' => true,
            'is_default' => true,
            'priority' => 10,
        ])
        ->assertSessionHasErrors('default_model');
});

test('setting a default provider enables it and clears the previous default', function () {
    $user = User::factory()->administrator()->create();
    app(EnsureDefaultLlmProviders::class)();

    $openAi = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_OPENAI)
        ->firstOrFail();
    $deepSeek = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_DEEPSEEK)
        ->firstOrFail();

    $openAi->markAsDefault();

    $this->actingAs($user)
        ->patch(route('llm-providers.default', $deepSeek))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('llm-providers.index'));

    expect($openAi->refresh()->is_default)->toBeFalse()
        ->and($deepSeek->refresh()->is_default)->toBeTrue()
        ->and($deepSeek->is_enabled)->toBeTrue();
});

test('guests cannot test an llm provider connection', function () {
    app(EnsureDefaultLlmProviders::class)();
    $provider = LlmProvider::query()->firstOrFail();

    $this->post(route('llm-providers.test-connection', $provider))
        ->assertRedirect(route('login'));
});

test('authenticated users can test a saved OpenAI-compatible provider connection', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.example.test/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'OK']],
            ],
            'usage' => [
                'prompt_tokens' => 12,
                'completion_tokens' => 1,
            ],
        ]),
    ]);

    $provider = LlmProvider::query()->create([
        'provider' => LlmProvider::PROVIDER_DEEPSEEK,
        'name' => 'DeepSeek Test',
        'api_key' => 'secret-key',
        'base_url' => 'https://api.example.test/v1',
        'default_model' => 'deepseek-test',
        'supported_models' => ['deepseek-test'],
        'is_enabled' => true,
        'is_default' => true,
        'is_custom' => false,
        'priority' => 10,
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->postJson(route('llm-providers.test-connection', $provider))
        ->assertOk()
        ->assertJson([
            'successful' => true,
            'message' => '连接测试成功。',
            'provider' => 'DeepSeek Test',
            'model' => 'deepseek-test',
            'error_code' => null,
        ])
        ->assertJsonPath('duration_ms', fn (mixed $duration): bool => is_int($duration) && $duration >= 0);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.example.test/v1/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer secret-key')
        && $request['model'] === 'deepseek-test'
        && $request['messages'][1]['content'] === 'Reply with OK only.'
        && $request['max_tokens'] === 128);

    expect(LlmCall::query()->count())->toBe(0);
});

test('connection test rejects providers without a saved API key without sending a request', function () {
    Http::preventStrayRequests();

    app(EnsureDefaultLlmProviders::class)();
    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_OPENAI)
        ->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->postJson(route('llm-providers.test-connection', $provider))
        ->assertBadRequest()
        ->assertJson([
            'successful' => false,
            'message' => '请先保存 API Key。',
            'error_code' => 'missing_api_key',
        ]);

    Http::assertNothingSent();
});

test('connection test returns a sanitized authentication failure', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.example.test/v1/chat/completions' => Http::response([
            'error' => ['message' => 'raw provider credential details'],
        ], 401),
    ]);

    $provider = LlmProvider::query()->create([
        'provider' => LlmProvider::PROVIDER_OPENAI,
        'name' => 'OpenAI Test',
        'api_key' => 'invalid-secret',
        'base_url' => 'https://api.example.test/v1',
        'default_model' => 'gpt-test',
        'supported_models' => ['gpt-test'],
        'is_enabled' => true,
        'is_default' => true,
        'is_custom' => false,
        'priority' => 10,
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->postJson(route('llm-providers.test-connection', $provider))
        ->assertStatus(502)
        ->assertJson([
            'successful' => false,
            'message' => '身份验证失败，请检查 API Key。',
            'error_code' => 'authentication_failed',
        ])
        ->assertDontSee('raw provider credential details')
        ->assertDontSee('invalid-secret');
});
