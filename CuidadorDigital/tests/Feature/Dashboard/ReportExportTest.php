<?php

namespace Tests\Feature\Dashboard;

use App\Enums\DoseStatus;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_export_csv_report_with_utf8_bom_and_data(): void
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
        Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Ben-u-ron 1000 mg',
        ]);

        $response = $this->actingAs($patient)
            ->get(route('dashboard.export.csv'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Núcleo de Teste', $content);
        $this->assertStringContainsString('Ben-u-ron 1000 mg', $content);
    }

    public function test_member_can_view_printable_visual_report(): void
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

        $this->actingAs($patient)
            ->get(route('dashboard.export.visual'))
            ->assertOk()
            ->assertSee('Relatório de Acompanhamento — Núcleo de Teste')
            ->assertSee('Imprimir / Guardar PDF');
    }

    public function test_dashboard_exposes_custom_date_range_and_all_time_exports_multi_year_history(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'name' => 'Núcleo Histórico',
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        $medication = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Aspirina 100 mg',
        ]);
        $schedule = Schedule::factory()->create([
            'nucleus_id' => $nucleus->id,
        ]);
        $metricConfig = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
        ]);

        $oldDate = now()->subDays(500);
        DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $medication->id,
            'scheduled_for' => $oldDate,
            'status' => DoseStatus::Confirmed,
            'consumed_dose' => 1,
            'consumed_at' => $oldDate->copy()->addMinutes(5),
        ]);
        MetricRecord::factory()->create([
            'nucleus_id' => $nucleus->id,
            'patient_id' => $patient->id,
            'metric_config_id' => $metricConfig->id,
            'value' => 97,
            'unit' => '%',
            'recorded_at' => $oldDate,
        ]);

        // Dashboard renders custom date picker + all-time option and loads cleanly with range=all.
        $this->actingAs($patient)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('Todo o histórico')
            ->assertSee('Intervalo personalizado')
            ->assertSee('CSV (todo o histórico)');

        $this->actingAs($patient)
            ->get(route('dashboard.index', ['range' => 'all']))
            ->assertOk()
            ->assertSee('Todo o histórico');

        // CSV all-time export includes the 500-day-old dose and biometric record (beyond 366-day clamp).
        $csvResponse = $this->actingAs($patient)
            ->get(route('dashboard.export.csv', ['range' => 'all']));
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString($oldDate->format('d/m/Y H:i'), $csv);
        $this->assertStringContainsString('Aspirina 100 mg', $csv);

        // Printable visual report with range=all includes the old record and displays the all-time label.
        $this->actingAs($patient)
            ->get(route('dashboard.export.visual', ['range' => 'all']))
            ->assertOk()
            ->assertSee('(Todo o histórico)')
            ->assertSee($oldDate->format('d/m/Y H:i'));

        // Custom narrow range excludes the 500-day-old record.
        $narrowCsv = $this->actingAs($patient)
            ->get(route('dashboard.export.csv', [
                'from' => now()->subDays(5)->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->streamedContent();
        $this->assertStringNotContainsString($oldDate->format('d/m/Y H:i'), $narrowCsv);

        // API report export supports range=all as well.
        Sanctum::actingAs($patient);
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/reports/export?range=all")
            ->assertOk()
            ->assertJsonPath('from', $oldDate->toDateString())
            ->assertJsonCount(1, 'dose_logs')
            ->assertJsonCount(1, 'metric_records');
    }
}
