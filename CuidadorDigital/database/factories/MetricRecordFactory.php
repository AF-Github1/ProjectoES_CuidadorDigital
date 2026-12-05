<?php

namespace Database\Factories;

use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MetricRecord>
 */
class MetricRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'patient_id' => User::factory()->patient(),
            'metric_config_id' => fn (array $attributes) => MetricConfig::factory()->create(['nucleus_id' => $attributes['nucleus_id']])->id,
            'value' => 97.00,
            'unit' => '%',
            'is_irregular' => false,
            'recorded_at' => now(),
        ];
    }

    public function irregular(): static
    {
        return $this->state(fn () => [
            'value' => 89.00,
            'is_irregular' => true,
        ]);
    }
}
