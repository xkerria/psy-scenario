<?php

namespace App\Http\Controllers;

use App\Actions\Llm\TestLlmProviderConnection;
use App\Models\LlmProvider;
use Illuminate\Http\JsonResponse;

class TestLlmProviderConnectionController extends Controller
{
    public function __invoke(
        LlmProvider $llmProvider,
        TestLlmProviderConnection $testConnection,
    ): JsonResponse {
        $result = $testConnection($llmProvider);

        return response()->json($result->toArray(), $result->statusCode);
    }
}
