<?php

namespace Database\Factories;

use App\Models\LlmBudgetAlert;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LlmBudgetAlert>
 */
class LlmBudgetAlertFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scope' => LlmBudgetAlert::SCOPE_DAILY,
            'period_start' => today(),
            'threshold_percent' => 80,
            'budget_tokens' => 100000,
            'used_tokens' => 80000,
            'estimated_cost' => 1.250000,
            'triggered_at' => now(),
        ];
    }
}
