<?php

namespace Tests\Feature\Biometrics;

use App\Enums\DeviceStatus;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use App\Services\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LocationHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_record_persists_and_appears_in_patient_history_with_date_filter(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
            'device_status' => DeviceStatus::Unknown,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        $service = app(LocationService::class);
        $service->recordLocation($nucleus, 37.7412, -25.6756, 'Em casa', Carbon::parse('2026-12-01 10:00:00'));
        $service->recordLocation($nucleus, 37.7450, -25.6700, 'Centro de Saúde', Carbon::parse('2026-12-05 15:30:00'));

        $this->assertSame(DeviceStatus::Online, $nucleus->fresh()->device_status);

        $this->actingAs($patient)
            ->get(route('locations.index'))
            ->assertOk()
            ->assertSee('Em casa')
            ->assertSee('Centro de Saúde');

        $this->actingAs($patient)
            ->get(route('locations.index', ['from' => '2026-12-04', 'to' => '2026-12-06']))
            ->assertOk()
            ->assertSee('Centro de Saúde')
            ->assertDontSee('Em casa');
    }
}
