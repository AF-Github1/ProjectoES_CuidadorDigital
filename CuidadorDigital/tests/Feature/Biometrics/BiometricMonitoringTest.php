<?php

namespace Tests\Feature\Biometrics;

use App\Enums\DeviceStatus;
use App\Enums\NucleusPermission;
use App\Events\IrregularMetricDetectedEvent;
use App\Models\MetricConfig;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use App\Services\BiometricService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BiometricMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_create_and_update_monitored_metric_config(): void
    {
        $editor = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $editor->id,
        ]);

        $this->actingAs($editor)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('metrics.create'))->assertOk();

        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->post(route('metrics.store'), [
                'metric_type' => 'Glicemia',
                'unit' => 'mg/dL',
                'min_limit' => 70,
                'max_limit' => 140,
                'webhook_source' => 'https://sensor.exemplo.pt/glicemia',
            ])
            ->assertRedirect(route('metrics.create'));

        $config = MetricConfig::where('metric_type', 'Glicemia')->firstOrFail();
        $this->assertSame(70.0, $config->min_limit);
        $this->assertSame(140.0, $config->max_limit);

        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->patch(route('metrics.update', $config), [
                'min_limit' => 75,
                'max_limit' => 150,
            ])
            ->assertRedirect(route('metrics.create'));

        $this->assertSame(75.0, $config->fresh()->min_limit);
        $this->assertSame(150.0, $config->fresh()->max_limit);
    }

    public function test_basic_member_cannot_create_metric_config(): void
    {
        $basic = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $basic->id,
            'permission' => NucleusPermission::Basic,
        ]);

        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('metrics.create'))->assertForbidden();
        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleus->id])->post(route('metrics.store'), [
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
        ])->assertForbidden();
    }

    public function test_min_limit_must_be_strictly_less_than_max_limit(): void
    {
        $editor = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $editor->id,
        ]);

        $this->actingAs($editor)
            ->postJson(route('metrics.store'), [
                'metric_type' => 'Oxigénio',
                'unit' => '%',
                'min_limit' => 100,
                'max_limit' => 94,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('max_limit');
    }

    public function test_normal_metric_reading_updates_heartbeat_without_firing_irregular_event(): void
    {
        Event::fake([IrregularMetricDetectedEvent::class]);

        $nucleus = Nucleus::factory()->create([
            'device_status' => DeviceStatus::Unknown,
            'last_device_heartbeat_at' => null,
        ]);
        $config = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'min_limit' => 94,
            'max_limit' => 100,
        ]);

        $record = app(BiometricService::class)->recordReading($nucleus, $config, 97.0);

        $this->assertFalse($record->is_irregular);
        $this->assertSame(DeviceStatus::Online, $nucleus->fresh()->device_status);
        $this->assertNotNull($nucleus->fresh()->last_device_heartbeat_at);
        Event::assertNotDispatched(IrregularMetricDetectedEvent::class);
    }

    public function test_out_of_range_metric_reading_marks_irregular_and_dispatches_event(): void
    {
        Event::fake([IrregularMetricDetectedEvent::class]);

        $nucleus = Nucleus::factory()->create();
        $config = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'min_limit' => 94,
            'max_limit' => 100,
        ]);

        $record = app(BiometricService::class)->recordReading($nucleus, $config, 90.0);

        $this->assertTrue($record->is_irregular);
        Event::assertDispatched(
            IrregularMetricDetectedEvent::class,
            fn (IrregularMetricDetectedEvent $event) => $event->metricRecord->id === $record->id
        );
    }
}
