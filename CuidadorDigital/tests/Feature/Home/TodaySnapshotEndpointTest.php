<?php

namespace Tests\Feature\Home;

use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TodaySnapshotEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_fetch_today_snapshot_json_for_offline_cache(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'name' => 'Núcleo de Teste',
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'notification_interval_minutes' => 10,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id, 'name' => 'Ben-u-ron 1000 mg']);
        $schedule = Schedule::factory()->create([
            'nucleus_id' => $nucleus->id,
            'times_to_take' => ['08:30'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => now()->toDateString(),
        ]);
        $schedule->medications()->attach($med->id, ['dose_quantity' => 1]);

        $this->actingAs($patient)
            ->getJson(route('nuclei.today-snapshot', $nucleus))
            ->assertOk()
            ->assertJsonPath('nucleus_id', $nucleus->id)
            ->assertJsonPath('nucleus_name', 'Núcleo de Teste')
            ->assertJsonPath('notification_interval_minutes', 10)
            ->assertJsonStructure([
                'nucleus_id',
                'nucleus_name',
                'synced_at',
                'notification_interval_minutes',
                'doses' => [
                    ['id', 'medication_name', 'dose', 'scheduled_for', 'time', 'status', 'confirm_url'],
                ],
            ]);
    }

    public function test_non_member_receives_403_on_today_snapshot(): void
    {
        $outsider = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();

        $this->actingAs($outsider)
            ->getJson(route('nuclei.today-snapshot', $nucleus))
            ->assertForbidden();
    }
}
