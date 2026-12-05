<?php

namespace Database\Factories;

use App\Enums\NucleusPermission;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NucleusMember>
 */
class NucleusMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'user_id' => User::factory(),
            'permission' => NucleusPermission::Basic,
            'is_super_admin' => false,
        ];
    }

    public function edit(): static
    {
        return $this->state(fn () => [
            'permission' => NucleusPermission::Edit,
            'is_super_admin' => false,
        ]);
    }

    public function full(): static
    {
        return $this->state(fn () => [
            'permission' => NucleusPermission::Full,
            'is_super_admin' => false,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'permission' => NucleusPermission::Full,
            'is_super_admin' => true,
        ]);
    }
}
