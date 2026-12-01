<?php

namespace Database\Seeders;

use App\Models\Category;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (CategoryFactory::CATEGORIES as $name) {
            Category::create([
                'name' => $name,
                'description' => 'Equipamentos profissionais da categoria '.mb_strtolower($name).' para construção civil e obras públicas.',
            ]);
        }
    }
}
