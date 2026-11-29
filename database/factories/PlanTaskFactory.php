<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\PlanTask>
 */
class PlanTaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'date' => now()->format('Y-m-d'),
            'hour' => $this->faker->numberBetween(0, 23),
            'title' => $this->faker->sentence(3),
            'status' => 'todo',
        ];
    }
}
