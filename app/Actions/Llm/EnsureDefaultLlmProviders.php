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
            LlmProvider::query()->firstOrCreate(
                ['provider' => $definition['provider']],
                [
                    'name' => $definition['name'],
                    'priority' => $definition['priority'],
                ],
            );
        }

        return LlmProvider::query()
            ->orderBy('priority')
            ->orderBy('name')
            ->get();
    }
}
