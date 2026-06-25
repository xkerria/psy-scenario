<?php

namespace Database\Factories;

use App\Models\LlmUsageLedger;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LlmUsageLedger>
 */
class LlmUsageLedgerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => 'openai',
            'model' => 'test-model',
            'prompt_version' => 'test-v1',
            'status' => LlmUsageLedger::STATUS_SUCCEEDED,
            'operation' => 'training_round',
            'estimated_tokens' => 100,
            'reserved_tokens' => 100,
            'input_tokens' => 60,
            'output_tokens' => 40,
            'charged_tokens' => 100,
            'duration_ms' => 1200,
            'attempt' => 1,
            'pricing_currency' => 'USD',
            'input_token_price_per_million' => 1.250000,
            'output_token_price_per_million' => 5.000000,
            'estimated_cost' => 0.000275,
        ];
    }
}
