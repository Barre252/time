<?php

namespace Database\Factories;

use App\Models\PlanSeries;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanSeries>
 */
class PlanSeriesFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'title' => $this->faker->sentence(2),
            'hour' => $this->faker->numberBetween(0, 23),
            'frequency' => PlanSeries::WEEKLY,
            'weekdays' => PlanSeries::EVERY_DAY,
            'interval_weeks' => 1,
            'starts_on' => now()->format('Y-m-d'),
            'ends_on' => null,
        ];
    }
}
