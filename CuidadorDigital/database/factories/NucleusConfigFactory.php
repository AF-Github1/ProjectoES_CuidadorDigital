<?php

namespace Database\Factories;

use App\Models\Nucleus;
use App\Models\NucleusConfig;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NucleusConfig>
 */
class NucleusConfigFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'notification_interval_minutes' => 10,
            'notification_retries' => 3,
            'device_timeout_minutes' => 30,
        ];
    }
}
