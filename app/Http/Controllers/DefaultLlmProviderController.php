<?php

namespace App\Http\Controllers;

use App\Models\LlmProvider;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DefaultLlmProviderController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(LlmProvider $llmProvider): RedirectResponse
    {
        $llmProvider->markAsDefault();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Default LLM provider updated.')]);

        return to_route('llm-providers.index');
    }
}
