<?php

namespace App\Actions\Llm;

use App\Models\LlmProvider;
use Illuminate\Database\Eloquent\Collection;

class EnsureDefaultLlmProviders
{
    /**
     * @return Collection<int, LlmProvider>
     */
    public function __invoke(): Collection
    {
        foreach (LlmProvider::defaultProviderDefinitions() as $definition) {
            $provider = LlmProvider::query()->firstOrNew(['provider' => $definition['provider']]);

            if (! $provider->exists) {
                $provider->fill([
                    'name' => $definition['name'],
                    'priority' => $definition['priority'],
                ]);
            }

            $provider->forceFill([
                'base_url' => $provider->base_url ?: $definition['base_url'],
                'default_model' => $provider->default_model ?: $definition['default_model'],
                'supported_models' => $provider->supported_models ?: $definition['supported_models'],
                'is_custom' => false,
            ])->save();
        }

        return LlmProvider::query()
            ->orderBy('priority')
            ->orderBy('name')
            ->get();
    }
}
