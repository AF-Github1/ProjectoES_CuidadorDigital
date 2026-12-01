<?php

namespace Database\Factories;

use App\Enums\AdminPermission;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Admin>
 */
class AdminFactory extends Factory
{
    protected $model = Admin::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        $faker = fake('pt_PT');

        return [
            'name' => $faker->name(),
            'email' => $faker->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'permission' => AdminPermission::Full->value,
        ];
    }

    public function full(): static
    {
        return $this->state(fn () => [
            'permission' => AdminPermission::Full->value,
        ]);
    }

    public function partial(): static
    {
        return $this->state(fn () => [
            'permission' => AdminPermission::Partial->value,
        ]);
    }

    public function readOnly(): static
    {
        return $this->state(fn () => [
            'permission' => AdminPermission::ReadOnly->value,
        ]);
    }
}
