<?php

namespace Database\Factories;

use App\Models\PromptEvaluationBatch;
use App\Models\PromptTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromptEvaluationBatch>
 */
class PromptEvaluationBatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'prompt_template_id' => PromptTemplate::factory(),
            'mode' => PromptEvaluationBatch::MODE_FAKE,
            'scope' => PromptEvaluationBatch::SCOPE_REGRESSION,
            'status' => PromptEvaluationBatch::STATUS_PENDING,
            'total_cases' => 1,
        ];
    }
}
