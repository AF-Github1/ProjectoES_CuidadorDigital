<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        $faker = fake('pt_PT');

        return [
            'name' => $faker->name(),
            'email' => $faker->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => $faker->numerify('9########'),
            'address' => $faker->address(),
        ];
    }
}
