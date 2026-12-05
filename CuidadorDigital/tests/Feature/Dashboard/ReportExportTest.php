<?php

namespace Tests\Feature\Dashboard;

use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
