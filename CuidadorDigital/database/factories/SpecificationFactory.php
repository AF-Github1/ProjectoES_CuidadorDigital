<?php

namespace Database\Factories;

use App\Models\Specification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Specification>
 */
class SpecificationFactory extends Factory
{
    protected $model = Specification::class;

    public function definition(): array
    {
        $faker = fake('pt_PT');
        $brand = $faker->randomElement([
            'Caterpillar',
            'Komatsu',
            'JCB',
            'Volvo',
            'Liebherr',
            'Bobcat',
            'Hitachi',
            'Manitou',
            'Genie',
        ]);

        $modelPrefix = $faker->randomElement(['EX', 'PC', 'JS', 'EC', 'R', 'E', 'ZX', 'MT', 'GS', 'D']);
        $length = $faker->randomFloat(1, 2.0, 12.0);
        $width = $faker->randomFloat(1, 1.0, 3.8);
        $height = $faker->randomFloat(1, 1.5, 4.2);

        return [
            'cat_code' => $faker->unique()->numberBetween(10000, 99999),
            'name' => $modelPrefix.'-'.$faker->numberBetween(10, 999),
            'weight' => $faker->randomFloat(2, 500, 40000),
            'consumption_type' => $faker->randomElement(['diesel', 'elétrico', 'híbrido']),
            'description' => 'Especificação técnica de equipamento '.$brand.' para trabalhos pesados.',
            'brand' => $brand,
            'dimension' => sprintf('%.1f x %.1f x %.1f m', $length, $width, $height),
            'time_price' => $faker->randomFloat(2, 60, 1200),
        ];
    }
}
