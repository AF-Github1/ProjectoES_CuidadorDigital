<?php

namespace Tests\Feature\Biometrics;

use App\Events\IrregularMetricDetectedEvent;
use App\Models\MetricConfig;
use App\Models\Nucleus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class DeviceSimulatorCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_artisan_device_simulate_ingests_reading_and_triggers_alert_when_irregular(): void
    {
        Event::fake([IrregularMetricDetectedEvent::class]);

        $nucleus = Nucleus::factory()->create();
        MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
        ]);

        $this->artisan('device:simulate', [
            'nucleusId' => $nucleus->id,
            '--metric' => 'Oxigénio',
            '--value' => '89',
            '--location' => 'Em casa',
        ])
            ->expectsOutputToContain('IRREGULAR')
            ->assertExitCode(0);

        $this->assertDatabaseHas('metric_records', [
            'nucleus_id' => $nucleus->id,
            'value' => 89,
            'is_irregular' => true,
        ]);
        $this->assertDatabaseHas('locations', ['location_name' => 'Em casa']);

        Event::assertDispatched(IrregularMetricDetectedEvent::class);
    }
}
