<?php

namespace App\Http\Controllers;

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Http\Requests\LlmProvider\StoreLlmProviderRequest;
use App\Http\Requests\LlmProvider\UpdateLlmProviderRequest;
use App\Models\LlmProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LlmProviderController extends Controller
{
    public function index(EnsureDefaultLlmProviders $ensureDefaultLlmProviders): Response
    {
        $providers = $ensureDefaultLlmProviders();

        return Inertia::render('llm-providers/Index', [
            'providers' => $providers->map(fn (LlmProvider $provider): array => [
                'id' => $provider->id,
                'provider' => $provider->provider,
                'name' => $provider->name,
                'base_url' => $provider->base_url,
                'default_model' => $provider->default_model,
                'supported_models' => $provider->supported_models ?? [],
                'is_enabled' => $provider->is_enabled,
                'is_default' => $provider->is_default,
                'is_custom' => $provider->is_custom,
                'priority' => $provider->priority,
                'has_api_key' => $provider->hasApiKey(),
                'api_key_preview' => $provider->apiKeyPreview(),
                'updated_at' => $provider->updated_at?->toISOString(),
            ])->values(),
        ]);
    }

    public function store(StoreLlmProviderRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $provider = LlmProvider::query()->create([
            'provider' => 'custom-'.Str::of((string) Str::ulid())->lower()->toString(),
            'name' => $validated['name'],
            'base_url' => $validated['base_url'],
            'api_key' => $validated['api_key'],
            'supported_models' => $validated['supported_models'],
            'default_model' => $validated['default_model'],
            'is_enabled' => true,
            'is_default' => false,
            'is_custom' => true,
            'priority' => ((int) LlmProvider::query()->max('priority')) + 10,
        ]);

        if ($validated['is_default']) {
            $provider->markAsDefault();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Custom LLM provider created.')]);

        return to_route('llm-providers.index');
    }

    public function update(UpdateLlmProviderRequest $request, LlmProvider $llmProvider): RedirectResponse
    {
        $validated = $request->validated();

        $llmProvider->fill([
            'name' => $validated['name'],
            'base_url' => $validated['base_url'],
            'supported_models' => $validated['supported_models'],
            'default_model' => $validated['default_model'],
            'is_enabled' => $validated['is_enabled'],
            'is_default' => false,
            'priority' => $validated['priority'],
        ]);

        if ($request->filled('api_key')) {
            $llmProvider->api_key = $request->string('api_key')->trim()->toString();
        }

        $llmProvider->save();

        if ($validated['is_default']) {
            $llmProvider->markAsDefault();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('LLM provider updated.')]);

        return to_route('llm-providers.index');
    }
}
