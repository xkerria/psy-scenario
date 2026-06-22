<?php

namespace Database\Factories;

use App\Models\ProductEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductEvent>
 */
class ProductEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'visitor_id' => (string) Str::ulid(),
            'event' => 'test.event',
            'metadata' => [],
            'occurred_at' => now(),
        ];
    }
}
