<?php

namespace Tests\Feature\Dashboard;

use App\Enums\DoseStatus;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAnalyticsAndCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_view_dashboard_kpis_charts_and_notifications(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'name' => 'Núcleo de Teste',
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id]);
        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => false]);

        DoseLog::factory()->confirmed($patient)->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => now()->subDay()->setTime(8, 30),
        ]);
        DoseLog::factory()->missed()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => now()->subDay()->setTime(16, 30),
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
            'recorded_at' => now()->subHours(2),
        ]);

        NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'message' => 'Alerta de teste no dashboard',
        ]);

        $this->actingAs($patient)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('Adesão à medicação')
            ->assertSee('50%')
            ->assertSee('Tomas por dia')
            ->assertSee('Oxigénio')
            ->assertSee('97%')
            ->assertSee('Alerta de teste no dashboard');
    }

    public function test_dashboard_cache_invalidates_after_confirming_a_dose(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        $med = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'total_quantity' => 20,
            'min_quantity' => 5,
        ]);
        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => false]);
        $schedule->medications()->attach($med->id, ['dose_quantity' => 1]);

        $dose = DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => now()->setTime(9, 0),
            'status' => DoseStatus::Pending,
        ]);

        // Warm cache -> 0% adherence (0 of 1)
        $this->actingAs($patient)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('0%');

        // Confirm dose -> invalidates versioned dashboard cache
        $this->actingAs($patient)
            ->post(route('doses.confirm', $dose))
            ->assertRedirect();

        // Dashboard immediately reflects 100% adherence (1 of 1)
        $this->actingAs($patient)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('100%');
    }

    public function test_date_range_filter_updates_metrics_and_adherence(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id]);
        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => false]);

        // Confirmed 10 days ago (outside 7d range, inside 14d range)
        DoseLog::factory()->confirmed($patient)->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => now()->subDays(10)->setTime(9, 0),
        ]);

        // Missed yesterday (inside 7d range)
        DoseLog::factory()->missed()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => now()->subDay()->setTime(9, 0),
        ]);

        $this->actingAs($patient)
            ->get(route('dashboard.index', ['range' => 7]))
            ->assertOk()
            ->assertSee('0 de 1 tomas');

        $this->actingAs($patient)
            ->get(route('dashboard.index', ['range' => 14]))
            ->assertOk()
            ->assertSee('1 de 2 tomas');
    }
}
