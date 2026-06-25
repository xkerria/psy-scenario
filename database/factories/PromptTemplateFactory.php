<?php

namespace Database\Factories;

use App\Models\PromptTemplate;
use App\PromptType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromptTemplate>
 */
class PromptTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $revision = fake()->unique()->numberBetween(2, 10000);

        return [
            'version' => "dorm-goals-v{$revision}",
            'type' => PromptType::Goals->value,
            'revision' => $revision,
            'system_prompt' => 'Generate structured communication goals.',
            'user_prompt_template' => "Context:\n{context}",
            'is_active' => false,
        ];
    }
}
