<?php

namespace Tests\Feature\Home;

use App\Enums\DeviceStatus;
use App\Enums\DoseStatus;
use App\Models\DoseLog;
use App\Models\Location;
use App\Models\LocationRecord;
use App\Models\Medication;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HomeScreenCaregiverStatesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_caregiver_home_shows_call_and_message_buttons_and_patient_status_panel(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06 08:40:00'));

        $patient = User::factory()->patient()->create([
            'name' => 'Teresa Vieira',
            'phone' => '+351 961 874 360',
        ]);
        $caregiver = User::factory()->caregiver()->create(['name' => 'João Pereira']);

        $nucleus = Nucleus::factory()->create([
            'name' => 'Núcleo de Teste',
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
            'device_status' => DeviceStatus::Online,
        ]);
        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $patient->id]);
        NucleusMember::factory()->full()->create(['nucleus_id' => $nucleus->id, 'user_id' => $caregiver->id]);

        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id, 'name' => 'Ben-u-ron 1000 mg']);
        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => false]);
        DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => Carbon::parse('2026-12-06 08:30:00'),
            'status' => DoseStatus::Pending,
        ]);

        $oxygen = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
        ]);
        MetricRecord::factory()->create([
            'nucleus_id' => $nucleus->id,
            'patient_id' => $patient->id,
            'metric_config_id' => $oxygen->id,
            'value' => 97,
            'unit' => '%',
            'is_irregular' => false,
        ]);

        $location = Location::factory()->create(['location_name' => 'Em casa']);
        LocationRecord::factory()->create([
            'location_id' => $location->id,
            'patient_id' => $patient->id,
            'nucleus_id' => $nucleus->id,
        ]);

        $this->actingAs($caregiver)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Ligar a Teresa')
            ->assertSee('tel:+351 961 874 360', false)
            ->assertSee('Mensagem')
            ->assertSee('Estado de Teresa')
            ->assertSee('97%')
            ->assertSee('Em casa')
            ->assertSee('Ligado');
    }

    public function test_caregiver_without_nucleus_sees_invite_code_onboarding(): void
    {
        $caregiver = User::factory()->caregiver()->create(['name' => 'Maria Costa']);

        $this->actingAs($caregiver)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Entrar num núcleo com código de convite')
            ->assertSee('CD-XXXX-XXXX');
    }
}
