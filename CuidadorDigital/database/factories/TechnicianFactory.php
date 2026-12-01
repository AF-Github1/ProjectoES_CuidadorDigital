<?php

namespace Database\Factories;

use App\Models\Technician;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Technician>
 */
class TechnicianFactory extends Factory
{
    protected $model = Technician::class;

    public function definition(): array
    {
        return [
            'name' => fake('pt_PT')->name(),
            'phone' => fake('pt_PT')->numerify('9########'),
            'status' => 1,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn () => [
            'status' => 0,
        ]);
    }
}
