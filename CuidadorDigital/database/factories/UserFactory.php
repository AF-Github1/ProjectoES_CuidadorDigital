<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+351 9'.fake()->unique()->numerify('## ### ###'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Caregiver,
            'birth_date' => fake()->date('Y-m-d', '-25 years'),
            'conditions' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function patient(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Patient,
            'birth_date' => fake()->date('Y-m-d', '-65 years'),
            'conditions' => 'Hipertensão ligeira',
        ]);
    }

    public function caregiver(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Caregiver,
            'conditions' => null,
        ]);
    }
}
