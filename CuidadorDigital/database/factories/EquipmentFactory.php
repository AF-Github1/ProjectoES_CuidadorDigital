<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Specification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        $faker = fake('pt_PT');

        return [
            'pin' => $faker->unique()->numberBetween(10000000, 99999999),
            'cat_code' => Specification::factory(),
            'id_location' => Location::factory()->warehouse(),
            'id_category' => Category::factory(),
            'acquired_date' => $faker->dateTimeBetween('-6 years', '-1 month')->format('Y-m-d'),
            'description' => $faker->optional(0.7)->sentence(),
        ];
    }
}
