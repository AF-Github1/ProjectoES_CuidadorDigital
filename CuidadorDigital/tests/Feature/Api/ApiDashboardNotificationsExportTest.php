<?php

namespace Tests\Feature\Api;

use App\Enums\ChannelType;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiDashboardNotificationsExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_dashboard_reports_notifications_channels_and_config_endpoints(): void
    {
        $admin = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $admin->id,
            'super_admin_id' => $admin->id,
        ]);
        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $admin->id]);

        $notification = NucleusNotification::factory()->alert()->create(['nucleus_id' => $nucleus->id]);

        Sanctum::actingAs($admin);

        // Dashboard
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/dashboard")
            ->assertOk()
            ->assertJsonStructure(['nucleus_id', 'kpis', 'adherence_chart', 'metric_charts', 'recent_notifications']);

        // Export JSON & CSV
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/reports/export?format=json")
            ->assertOk()
            ->assertJsonPath('nucleus_id', $nucleus->id);

        $csv = $this->get("/api/v1/nuclei/{$nucleus->id}/reports/export?format=csv");
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // Notifications list + resolve
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/notifications")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/notifications/{$notification->id}", ['status' => 'resolved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        // Channels CRUD
        $channelRes = $this->postJson("/api/v1/nuclei/{$nucleus->id}/channels", [
            'channel_type' => ChannelType::Email->value,
            'label' => 'Alertas',
            'address' => 'alertas@cuidadordigital.store',
        ])->assertCreated();

        $channelId = $channelRes->json('data.id');
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/channels")->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v1/nuclei/{$nucleus->id}/channels/{$channelId}")->assertNoContent();

        // Config show & update
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/config")
            ->assertOk()
            ->assertJsonPath('config.notification_interval_minutes', 10);

        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/config", [
            'notification_interval_minutes' => 15,
            'notification_retries' => 4,
            'device_timeout_minutes' => 45,
        ])
            ->assertOk()
            ->assertJsonPath('config.notification_interval_minutes', 15);

        // Today snapshot & live-state API endpoints
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/today-snapshot")->assertOk();
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/live-state")->assertOk();
    }
}
