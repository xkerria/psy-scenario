<?php

namespace App\Http\Controllers;

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Http\Requests\LlmProvider\UpdateLlmProviderRequest;
use App\Models\LlmProvider;
use Illuminate\Http\RedirectResponse;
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
                'is_enabled' => $provider->is_enabled,
                'is_default' => $provider->is_default,
                'priority' => $provider->priority,
                'has_api_key' => $provider->hasApiKey(),
                'api_key_preview' => $provider->apiKeyPreview(),
                'updated_at' => $provider->updated_at?->toISOString(),
            ])->values(),
        ]);
    }

    public function update(UpdateLlmProviderRequest $request, LlmProvider $llmProvider): RedirectResponse
    {
        $validated = $request->validated();

        $llmProvider->fill([
            'name' => $validated['name'],
            'base_url' => $validated['base_url'] ?: null,
            'default_model' => $validated['default_model'] ?: null,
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
