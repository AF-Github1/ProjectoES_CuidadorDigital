<?php

namespace Database\Factories;

use App\Enums\DeviceStatus;
use App\Models\Nucleus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Nucleus>
 */
class NucleusFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Núcleo de '.fake()->firstName(),
            'patient_id' => User::factory()->patient(),
            'super_admin_id' => fn (array $attributes) => $attributes['patient_id'],
            'device_api_token' => Str::random(48),
            'device_status' => DeviceStatus::Online,
            'last_device_heartbeat_at' => now(),
        ];
    }
}
