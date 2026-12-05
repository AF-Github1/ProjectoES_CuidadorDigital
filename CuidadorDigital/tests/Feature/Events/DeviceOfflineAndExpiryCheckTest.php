<?php

namespace Tests\Feature\Events;

use App\Enums\DeviceStatus;
use App\Enums\MedicationStatus;
use App\Enums\NotificationType;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceOfflineAndExpiryCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_stale_device_heartbeat_transitions_to_offline_and_alerts_nucleus(): void
    {
        $nucleus = Nucleus::factory()->create([
            'device_status' => DeviceStatus::Online,
            'last_device_heartbeat_at' => now()->subMinutes(45),
        ]);
        NucleusConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'device_timeout_minutes' => 30,
        ]);

        $this->artisan('devices:check-heartbeat')->assertExitCode(0);

        $this->assertSame(DeviceStatus::Offline, $nucleus->fresh()->device_status);
        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::DeviceOffline->value,
        ]);
    }

    public function test_expired_and_open_over_one_year_medications_generate_alerts(): void
    {
        $nucleus = Nucleus::factory()->create();

        $expiredMed = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Aspirina Antiga',
            'expiry_date' => now()->subDays(2)->toDateString(),
            'status' => MedicationStatus::Normal,
        ]);

        Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Xarope Aberto',
            'expiry_date' => now()->addYear()->toDateString(),
            'opened_at' => now()->subYear()->subDays(10)->toDateString(),
        ]);

        $this->artisan('medications:check-expiry')->assertExitCode(0);

        $this->assertSame(MedicationStatus::Expired, $expiredMed->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::MedicationExpired->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::MedicationOpenTooLong->value,
        ]);
    }
}
