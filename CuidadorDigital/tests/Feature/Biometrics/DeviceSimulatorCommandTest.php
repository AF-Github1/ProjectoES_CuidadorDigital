<?php

namespace Tests\Feature\Biometrics;

use App\Enums\DeviceStatus;
use App\Events\IrregularMetricDetectedEvent;
use App\Models\MetricConfig;
use App\Models\Nucleus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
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

    public function test_device_simulate_all_and_anomaly_mode_work_across_active_metrics(): void
    {
        Event::fake([IrregularMetricDetectedEvent::class]);

        $nucleus = Nucleus::factory()->create([
            'device_status' => DeviceStatus::Offline,
            'last_device_heartbeat_at' => null,
        ]);
        MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
            'is_active' => true,
        ]);
        MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Frequência Cardíaca',
            'unit' => 'bpm',
            'min_limit' => 55,
            'max_limit' => 105,
            'is_active' => true,
        ]);

        $this->artisan('device:simulate', ['--all' => true])
            ->assertExitCode(0);

        $this->assertSame(DeviceStatus::Online, $nucleus->fresh()->device_status);
        $this->assertNotNull($nucleus->fresh()->last_device_heartbeat_at);
        $this->assertDatabaseCount('metric_records', 2);
        $this->assertDatabaseCount('location_records', 1);
        Event::assertNotDispatched(IrregularMetricDetectedEvent::class);

        // Forced anomaly mode generates irregular readings and dispatches alerts
        $this->artisan('device:simulate', [
            'nucleusId' => $nucleus->id,
            '--metric' => 'Oxigénio',
            '--anomaly' => true,
        ])
            ->expectsOutputToContain('IRREGULAR')
            ->assertExitCode(0);

        Event::assertDispatched(IrregularMetricDetectedEvent::class);
    }

    public function test_device_simulate_via_http_posts_to_process_api_with_device_token(): void
    {
        config(['app.url' => 'https://cuidadordigital.store']);

        Http::fake([
            'https://cuidadordigital.store/api/process/patients/*/metrics' => Http::response([
                'data' => ['is_irregular' => false],
            ], 201),
            'https://cuidadordigital.store/api/process/patients/*/locations' => Http::response([
                'data' => ['id' => 1],
            ], 201),
        ]);

        $nucleus = Nucleus::factory()->create([
            'device_api_token' => 'test-device-token-123',
        ]);
        $config = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
        ]);

        $this->artisan('device:simulate', [
            '--all' => true,
            '--via-http' => true,
        ])->assertExitCode(0);

        Http::assertSent(fn (HttpClientRequest $req): bool => $req->url() === "https://cuidadordigital.store/api/process/patients/{$nucleus->patient_id}/metrics"
            && $req->hasHeader('X-Device-Token', 'test-device-token-123')
            && $req['metric_config_id'] === $config->id
        );

        Http::assertSent(fn (HttpClientRequest $req): bool => $req->url() === "https://cuidadordigital.store/api/process/patients/{$nucleus->patient_id}/locations"
            && $req->hasHeader('X-Device-Token', 'test-device-token-123')
        );
    }
}
