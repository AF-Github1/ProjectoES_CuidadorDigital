<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use OverflowException;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        'Escavadoras',
        'Mini-escavadoras',
        'Bulldozers',
        'Plataformas elevador',
        'Gruas',
        'Compactadores',
        'Geradores',
        'Empilhadores',
        'Dumpers',
        'Retroescavadoras',
        'Baterias e Energia',
        'Betoneiras e Ferramentas',
        'Andaimes e Estruturas',
    ];

    public function definition(): array
    {
        $faker = fake('pt_PT');

        try {
            $name = $faker->unique()->randomElement(self::CATEGORIES);
        } catch (OverflowException) {
            $name = $faker->randomElement(self::CATEGORIES).' '.$faker->unique()->numberBetween(1, 99999);
        }

        return [
            'name' => $name,
            'description' => 'Equipamentos profissionais da categoria '.mb_strtolower($name).' para obra e construção civil.',
        ];
    }
}
