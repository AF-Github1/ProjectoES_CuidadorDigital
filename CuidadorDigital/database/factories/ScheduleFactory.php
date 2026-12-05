<?php

namespace Database\Factories;

use App\Models\Nucleus;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'label' => fake()->randomElement(['Manhã', 'Almoço', 'Tarde', 'Noite']),
            'times_to_take' => ['08:30'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => now()->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ];
    }
}
