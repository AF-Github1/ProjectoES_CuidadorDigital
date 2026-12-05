<?php

namespace Tests\Feature\EndToEnd;

use App\Enums\ChannelType;
use App\Enums\DeviceStatus;
use App\Enums\DoseStatus;
use App\Enums\MedicationStatus;
use App\Enums\NotificationType;
use App\Enums\NucleusPermission;
use App\Jobs\SendExternalChannelAlertJob;
use App\Models\Channel;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\MetricConfig;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase3ScenariosTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_full_phase3_presentation_scenarios_end_to_end(): void
    {
        Queue::fake([SendExternalChannelAlertJob::class]);
        RateLimiter::clear('register:127.0.0.1');
        RateLimiter::clear('api-register:127.0.0.1');

        Carbon::setTestNow(Carbon::parse('2026-12-06 08:30:00'));

        // Scenario 1 (UC1 + UC6 + UC7): Patient registers, invites Maria (basic) & João (full)
        $this->post('/registo', [
            'role' => 'patient',
            'name' => 'Teresa Vieira',
            'email' => 'teresa.e2e@cuidadordigital.store',
            'phone' => '+351 961 100 001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('home'));

        $teresa = User::where('email', 'teresa.e2e@cuidadordigital.store')->firstOrFail();
        $nucleus = Nucleus::where('patient_id', $teresa->id)->firstOrFail();
        $this->assertTrue($teresa->isSuperAdminOf($nucleus));

        Channel::create([
            'nucleus_id' => $nucleus->id,
            'channel_type' => ChannelType::Email,
            'label' => 'Alertas',
            'address' => 'alertas@cuidadordigital.store',
            'is_active' => true,
        ]);

        // Generate invite for Maria (basic)
        $this->actingAs($teresa)
            ->post(route('nuclei.invites.store', $nucleus), ['permission' => 'basic'])
            ->assertRedirect();
        $mariaInvite = $nucleus->inviteLinks()->latest('id')->firstOrFail();

        $this->post('/logout');
        $this->post('/registo', [
            'role' => 'caregiver',
            'name' => 'Maria Costa',
            'email' => 'maria.e2e@cuidadordigital.store',
            'phone' => '+351 912 100 002',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'invite_token' => $mariaInvite->token,
        ])->assertRedirect(route('home'));

        $maria = User::where('email', 'maria.e2e@cuidadordigital.store')->firstOrFail();
        $this->assertSame(NucleusPermission::Basic, $maria->permissionIn($nucleus));

        // Generate invite for João (full) and another Full admin Ana
        $this->actingAs($teresa)
            ->post(route('nuclei.invites.store', $nucleus), ['permission' => 'full'])
            ->assertRedirect();
        $joaoInvite = $nucleus->inviteLinks()->latest('id')->firstOrFail();

        $joao = User::factory()->caregiver()->create(['name' => 'João Pereira']);
        $this->actingAs($joao)
            ->post(route('invites.accept', ['token' => $joaoInvite->token]))
            ->assertRedirect(route('home'));
        $this->assertSame(NucleusPermission::Full, $joao->permissionIn($nucleus));

        // Scenario 2 (UC4 + UC5 + UC2 + UC3 / SD1): Add Ben-u-ron & Brufen (6, min 5), confirm Brufen -> low_stock
        $this->actingAs($teresa)
            ->post(route('inventory.store'), [
                'name' => 'Ben-u-ron 1000 mg',
                'dosage_quantity' => 1,
                'unit_type' => 'comprimidos',
                'total_quantity' => 24,
                'min_quantity' => 5,
            ])->assertRedirect(route('inventory.index'));

        $this->actingAs($teresa)
            ->post(route('inventory.store'), [
                'name' => 'Brufen 400 mg',
                'dosage_quantity' => 1,
                'unit_type' => 'comprimidos',
                'total_quantity' => 6,
                'min_quantity' => 5,
                'week_days' => [0, 1, 2, 3, 4, 5, 6],
                'times_to_take' => ['08:30'],
                'start_date' => '2026-12-06',
            ])->assertRedirect(route('inventory.index'));

        $brufen = Medication::where('name', 'Brufen 400 mg')->firstOrFail();
        $brufenDose = DoseLog::where('medication_id', $brufen->id)->firstOrFail();

        $this->actingAs($teresa)
            ->post(route('doses.confirm', $brufenDose))
            ->assertRedirect();

        $this->assertSame(DoseStatus::Confirmed, $brufenDose->fresh()->status);
        $this->assertSame(5.0, $brufen->fresh()->total_quantity);
        $this->assertSame(MedicationStatus::LowStock, $brufen->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::LowStock->value,
        ]);

        // Scenario 3 (UC9 + SD2): Configure Oxigénio (94-100%) and ingest 91% via Device Token
        $this->actingAs($teresa)
            ->post(route('metrics.store'), [
                'metric_type' => 'Oxigénio',
                'unit' => '%',
                'min_limit' => 94,
                'max_limit' => 100,
            ])->assertRedirect(route('metrics.create'));

        $this->withHeaders(['X-Device-Token' => $nucleus->device_api_token])
            ->postJson("/api/process/patients/{$teresa->id}/metrics", [
                'metric_type' => 'Oxigénio',
                'value' => 91,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_irregular', true);

        $this->assertSame(DeviceStatus::Online, $nucleus->fresh()->device_status);
        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::IrregularMetric->value,
        ]);

        // Scenario 4 (UC11): Create afternoon schedule for Ben-u-ron and escalate to missed
        $benuron = Medication::where('name', 'Ben-u-ron 1000 mg')->firstOrFail();
        $afternoonSchedule = Schedule::create([
            'nucleus_id' => $nucleus->id,
            'label' => 'Tarde',
            'times_to_take' => ['14:00'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => '2026-12-06',
            'is_active' => true,
        ]);
        $afternoonSchedule->medications()->attach($benuron->id, ['dose_quantity' => 1.0]);

        Carbon::setTestNow(Carbon::parse('2026-12-06 14:00:00'));
        $this->artisan('doses:dispatch-due')->assertExitCode(0);
        Carbon::setTestNow(Carbon::parse('2026-12-06 14:10:00'));
        $this->artisan('doses:dispatch-due')->assertExitCode(0);
        Carbon::setTestNow(Carbon::parse('2026-12-06 14:20:00'));
        $this->artisan('doses:dispatch-due')->assertExitCode(0);
        Carbon::setTestNow(Carbon::parse('2026-12-06 14:30:00'));
        $this->artisan('doses:dispatch-due')->assertExitCode(0);

        $missedLog = DoseLog::where('schedule_id', $afternoonSchedule->id)->firstOrFail();
        $this->assertSame(DoseStatus::Missed, $missedLog->status);
        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::DoseMissed->value,
        ]);

        // External channel jobs were dispatched across low_stock, irregular_metric, and dose_missed
        Queue::assertPushed(SendExternalChannelAlertJob::class, 3);

        // Scenario 5 (UC10 + Governance): Dashboard, CSV export, Full Admin restrictions, Super Admin transfer & delete
        $this->actingAs($teresa)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('50%')
            ->assertSee('Oxigénio');

        $csv = $this->actingAs($teresa)->get(route('dashboard.export.csv'));
        $csv->assertOk();
        $this->assertStringContainsString('Brufen 400 mg', $csv->streamedContent());

        // Add another Full admin so we verify João (Full) cannot edit another Full admin or delete nucleus
        $ana = User::factory()->caregiver()->create();
        $nucleus->members()->create([
            'user_id' => $ana->id,
            'permission' => NucleusPermission::Full,
            'is_super_admin' => false,
        ]);

        Sanctum::actingAs($joao);
        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/members/{$ana->id}", ['permission' => 'basic'])
            ->assertForbidden();
        $this->deleteJson("/api/v1/nuclei/{$nucleus->id}")
            ->assertForbidden();

        // Super Admin Teresa transfers leadership to João -> João can now delete nucleus (204)
        Sanctum::actingAs($teresa);
        $this->postJson("/api/v1/nuclei/{$nucleus->id}/super-admin/transfer", ['user_id' => $joao->id])
            ->assertOk();

        Sanctum::actingAs($joao);
        $this->deleteJson("/api/v1/nuclei/{$nucleus->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('nuclei', ['id' => $nucleus->id]);
        $this->assertSame(0, MetricConfig::where('nucleus_id', $nucleus->id)->count());
        $this->assertSame(0, NucleusNotification::where('nucleus_id', $nucleus->id)->count());
    }
}
