<?php

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Models\LlmProvider;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from llm provider settings', function () {
    $this->get(route('llm-providers.index'))
        ->assertRedirect(route('login'));
});

test('authenticated users can view default llm providers', function () {
    $this->withoutVite();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('llm-providers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('llm-providers/Index')
            ->has('providers', 6)
            ->where('providers.0.provider', LlmProvider::PROVIDER_OPENAI),
        );

    expect(LlmProvider::query()->count())->toBe(6);
});

test('provider configuration can be updated with an encrypted api key', function () {
    $user = User::factory()->create();
    app(EnsureDefaultLlmProviders::class)();

    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_DEEPSEEK)
        ->firstOrFail();

    $this->actingAs($user)
        ->patch(route('llm-providers.update', $provider), [
            'name' => 'DeepSeek Primary',
            'base_url' => 'https://api.example.test/v1',
            'api_key' => 'sk-test-secret',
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
        ->and($rawApiKey)->not->toBe('sk-test-secret')
        ->and($provider->apiKeyPreview())->toBe('•••• cret');
});

test('blank api key update keeps the existing credential', function () {
    $user = User::factory()->create();
    app(EnsureDefaultLlmProviders::class)();

    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_OPENAI)
        ->firstOrFail();
    $provider->update(['api_key' => 'sk-existing-secret']);

    $this->actingAs($user)
        ->patch(route('llm-providers.update', $provider), [
            'name' => 'OpenAI',
            'base_url' => null,
            'api_key' => '',
            'default_model' => null,
            'is_enabled' => true,
            'is_default' => false,
            'priority' => 10,
        ])
        ->assertSessionHasNoErrors();

    expect($provider->refresh()->api_key)->toBe('sk-existing-secret');
});

test('setting a default provider enables it and clears the previous default', function () {
    $user = User::factory()->create();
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
