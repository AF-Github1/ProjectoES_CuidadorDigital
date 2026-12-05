<?php

namespace Tests\Feature\Home;

use App\Enums\DoseStatus;
use App\Enums\MedicationStatus;
use App\Enums\NucleusPermission;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HomeScreenPatientStatesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_patient_home_shows_due_now_hero_and_confirm_button(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06 08:25:00'));

        [$patient, $nucleus, $med, $schedule] = $this->seedPatientWithMed('Ben-u-ron 1000 mg', 24, 5);
        DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => Carbon::parse('2026-12-06 08:30:00'),
            'status' => DoseStatus::Pending,
        ]);

        $this->actingAs($patient)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Agora')
            ->assertSee('Ben-u-ron 1000 mg')
            ->assertSee('Confirmar toma')
            ->assertSee('Doses de hoje');
    }

    public function test_patient_home_shows_confirmed_state_after_taking_dose(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06 08:35:00'));

        [$patient, $nucleus, $med, $schedule] = $this->seedPatientWithMed('Ben-u-ron 1000 mg', 24, 5);
        $nextMed = Medication::factory()->create(['nucleus_id' => $nucleus->id, 'name' => 'Omeprazol 20 mg']);

        DoseLog::factory()->confirmed($patient)->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => Carbon::parse('2026-12-06 08:30:00'),
            'consumed_at' => Carbon::parse('2026-12-06 08:31:00'),
        ]);
        DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $nextMed->id,
            'scheduled_for' => Carbon::parse('2026-12-06 12:30:00'),
            'status' => DoseStatus::Pending,
        ]);

        $this->actingAs($patient)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Toma registada')
            ->assertSee('Tomou o Ben-u-ron 1000 mg das 08:30')
            ->assertSee('Próxima toma: 12:30 — Omeprazol 20 mg');
    }

    public function test_patient_home_shows_delayed_amber_state_and_low_stock_banner(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06 08:42:00'));

        [$patient, $nucleus, $med, $schedule] = $this->seedPatientWithMed('Brufen 400 mg', 5, 5, MedicationStatus::LowStock);
        DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => Carbon::parse('2026-12-06 08:30:00'),
            'status' => DoseStatus::Pending,
        ]);

        $this->actingAs($patient)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Há 12 min')
            ->assertSee('Em atraso')
            ->assertSee('Stock Baixo: Brufen 400 mg');
    }

    public function test_patient_home_shows_missed_red_state_caregiver_notice_and_out_of_stock(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06 09:15:00'));

        [$patient, $nucleus, $med, $schedule] = $this->seedPatientWithMed('Brufen 400 mg', 0, 5, MedicationStatus::OutOfStock);

        $maria = User::factory()->caregiver()->create(['name' => 'Maria Costa']);
        $joao = User::factory()->caregiver()->create(['name' => 'João Pereira']);
        NucleusMember::factory()->create(['nucleus_id' => $nucleus->id, 'user_id' => $maria->id, 'permission' => NucleusPermission::Basic]);
        NucleusMember::factory()->full()->create(['nucleus_id' => $nucleus->id, 'user_id' => $joao->id]);

        DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => Carbon::parse('2026-12-06 08:30:00'),
            'status' => DoseStatus::Missed,
        ]);

        $this->actingAs($patient)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Não tomado')
            ->assertSee('Sem stock: Brufen 400 mg')
            ->assertSee('Os seus cuidadores já foram avisados: Maria e João');
    }

    /**
     * @return array{0: User, 1: Nucleus, 2: Medication, 3: Schedule}
     */
    private function seedPatientWithMed(
        string $name,
        float $stock,
        float $min,
        MedicationStatus $status = MedicationStatus::Normal,
    ): array {
        $patient = User::factory()->patient()->create(['name' => 'Teresa Vieira']);
        $nucleus = Nucleus::factory()->create([
            'name' => 'Núcleo de Teste',
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'notification_interval_minutes' => 10,
            'notification_retries' => 3,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);
        $med = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => $name,
            'total_quantity' => $stock,
            'min_quantity' => $min,
            'status' => $status,
        ]);
        $schedule = Schedule::factory()->create([
            'nucleus_id' => $nucleus->id,
            'is_active' => false,
        ]);

        return [$patient, $nucleus, $med, $schedule];
    }
}
