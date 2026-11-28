<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Entry>
 */
class EntryFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->subHours(2)->startOfMinute();

        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'task' => $this->faker->sentence(3),
            'started_at' => $start,
            'ended_at' => $start->copy()->addHour(),
        ];
    }

    public function running(): static
    {
        return $this->state(fn () => ['ended_at' => null]);
    }
}
