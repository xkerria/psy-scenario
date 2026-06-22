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
        ];
    }
}
