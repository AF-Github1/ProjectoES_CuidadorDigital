<?php

namespace Tests\Unit\Services;

use App\Models\MetricConfig;
use Tests\TestCase;

class BiometricThresholdUnitTest extends TestCase
{
    public function test_boundary_values_are_evaluated_accurately(): void
    {
        $config = new MetricConfig([
            'min_limit' => 94.0,
            'max_limit' => 100.0,
        ]);

        $this->assertFalse($config->isValueIrregular(94.0));
        $this->assertFalse($config->isValueIrregular(97.5));
        $this->assertFalse($config->isValueIrregular(100.0));
        $this->assertTrue($config->isValueIrregular(93.99));
        $this->assertTrue($config->isValueIrregular(100.01));
    }
}
