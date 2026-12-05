<?php

namespace Database\Factories;

use App\Models\MetricConfig;
use App\Models\Nucleus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MetricConfig>
 */
class MetricConfigFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'metric_type' => 'Oxigénio',
            'webhook_source' => null,
            'unit' => '%',
            'min_limit' => 94.00,
            'max_limit' => 100.00,
            'is_active' => true,
        ];
    }
}
