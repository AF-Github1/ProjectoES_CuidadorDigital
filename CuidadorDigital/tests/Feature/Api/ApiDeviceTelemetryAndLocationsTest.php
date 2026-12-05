<?php

namespace Tests\Feature\Api;

use App\Enums\NotificationType;
use App\Models\MetricConfig;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiDeviceTelemetryAndLocationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_token_ingests_metrics_and_locations_and_rejects_unauthenticated(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $patient->id]);

        MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
        ]);

        // Unauthenticated or wrong token -> 401
        $this->postJson("/api/process/patients/{$patient->id}/metrics", [
            'metric_type' => 'Oxigénio',
            'value' => 97,
        ])->assertUnauthorized();

        $this->withHeaders(['X-Device-Token' => 'invalid-token'])
            ->postJson("/api/process/patients/{$patient->id}/metrics", [
                'metric_type' => 'Oxigénio',
                'value' => 97,
            ])->assertUnauthorized();

        // Valid X-Device-Token -> 201 and irregular triggers alert notification
        $this->withHeaders(['X-Device-Token' => $nucleus->device_api_token])
            ->postJson("/api/process/patients/{$patient->id}/metrics", [
                'metric_type' => 'Oxigénio',
                'value' => 90,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_irregular', true);

        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::IrregularMetric->value,
        ]);

        // Ingest location via X-Device-Token
        $this->withHeaders(['X-Device-Token' => $nucleus->device_api_token])
            ->postJson("/api/process/patients/{$patient->id}/locations", [
                'latitude' => 37.7412,
                'longitude' => -25.6756,
                'location_name' => 'Em casa',
            ])
            ->assertCreated()
            ->assertJsonPath('data.location.location_name', 'Em casa');

        // Retrieve patient location history via Sanctum
        Sanctum::actingAs($patient);
        $this->getJson("/api/v1/patients/{$patient->id}/locations?from=".now()->subDay()->toDateString().'&to='.now()->addDay()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.location.location_name', 'Em casa');
    }
}
