<?php

namespace Tests\Feature\Regression;

use App\Enums\ChannelType;
use App\Enums\DoseStatus;
use App\Enums\MedicationStatus;
use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\NucleusPermission;
use App\Jobs\SendExternalChannelAlertJob;
use App\Models\Channel;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use App\Models\User;
use App\Services\BiometricService;
use App\Services\ConsumptionService;
use App\Services\DashboardService;
use App\Services\ScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class AuditFixesRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_jobs_and_job_batches_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('failed_jobs'));
        $this->assertTrue(Schema::hasTable('job_batches'));
    }

    public function test_zero_nucleus_caregiver_is_redirected_gracefully_from_nucleus_get_routes(): void
    {
        $caregiver = User::factory()->caregiver()->create();

        foreach ([
            '/dashboard/exportar-csv',
            '/dashboard/relatorio',
            '/inventario/novo',
            '/regimes/novo',
            '/metricas/nova',
            '/definicoes/notificacoes',
            '/definicoes/membros',
            '/definicoes/convidar',
            '/definicoes/canais',
            '/definicoes/exportar',
        ] as $path) {
            $this->actingAs($caregiver)
                ->get($path)
                ->assertRedirect(route('home'));
        }

        $this->actingAs($caregiver)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Escolher núcleo')
            ->assertDontSee('ou crie um núcleo');
    }

    public function test_api_register_rolls_back_on_invalid_invite_token(): void
    {
        RateLimiter::clear('api-register:127.0.0.1');

        $this->postJson('/api/v1/auth/register', [
            'role' => 'caregiver',
            'name' => 'Cuidador Orfão',
            'email' => 'orfao@cuidadordigital.store',
            'phone' => '+351 961 000 111',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'invite_token' => 'INVALID-TOKEN-XYZ',
        ])->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'orfao@cuidadordigital.store']);
    }

    public function test_dashboard_cache_invalidates_on_metric_update_and_delete(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        $metric = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
        ]);

        // Warm versioned dashboard cache
        $this->actingAs($patient)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('Oxigénio');

        app(BiometricService::class)->updateConfig($metric, ['metric_type' => 'SpO2']);

        $this->actingAs($patient)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('SpO2');

        app(BiometricService::class)->deleteConfig($metric->fresh());

        $this->actingAs($patient)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertDontSee('SpO2');
    }

    public function test_malformed_date_params_do_not_throw_500_and_large_spans_are_clamped(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        $this->actingAs($patient)->get('/dashboard?from=invalid&to=2026-12-06')->assertOk();
        $this->actingAs($patient)->get('/dashboard/relatorio?from=invalid&to=2026-12-06')->assertOk();
        $this->actingAs($patient)->get('/localizacoes?from=invalid&to=invalid')->assertOk();
        $this->actingAs($patient)->get("/nucleos/{$nucleus->id}/estado-vivo?since=invalid&light=1")->assertOk();

        // Clamped span should not exceed 366 days
        $this->actingAs($patient)
            ->get('/dashboard?from=1900-01-01&to=2099-12-31')
            ->assertOk()
            ->assertSee('Período personalizado (366 dias)');
    }

    public function test_dashboard_excludes_future_pending_doses_from_red_status_and_emits_both_thresholds(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 6, 8, 0, 0, config('app.timezone')));

        try {
            [$patient, $nucleus] = $this->createPatientNucleus();
            $med = Medication::factory()->create(['nucleus_id' => $nucleus->id]);
            $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => false]);

            // Future pending dose later today
            DoseLog::factory()->create([
                'nucleus_id' => $nucleus->id,
                'schedule_id' => $schedule->id,
                'medication_id' => $med->id,
                'scheduled_for' => now()->setTime(16, 30),
                'status' => DoseStatus::Pending,
            ]);

            MetricConfig::factory()->create([
                'nucleus_id' => $nucleus->id,
                'metric_type' => 'Frequência Cardíaca',
                'unit' => 'bpm',
                'min_limit' => 55,
                'max_limit' => 105,
            ]);

            $data = app(DashboardService::class)->forNucleus($nucleus, now()->startOfDay(), now()->endOfDay());

            $this->assertSame(0, $data['kpis']['total_doses']);
            $this->assertSame(['#94A3B8'], $data['adherence_chart']['data']['datasets'][0]['backgroundColor']);
            $this->assertCount(2, $data['metric_charts'][0]['config']['options']['plugins']['thresholdLines']);
            $this->assertLessThan(55, $data['metric_charts'][0]['config']['options']['scales']['y']['suggestedMin']);
            $this->assertGreaterThan(105, $data['metric_charts'][0]['config']['options']['scales']['y']['suggestedMax']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_visual_report_renders_biometrics_and_csv_neutralizes_formula_injection(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus('=SUM(A1:A2)');

        $metric = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
        ]);

        MetricRecord::factory()->create([
            'nucleus_id' => $nucleus->id,
            'patient_id' => $patient->id,
            'metric_config_id' => $metric->id,
            'value' => 98,
            'unit' => '%',
            'recorded_at' => now()->subHour(),
        ]);

        $this->actingAs($patient)
            ->get(route('dashboard.export.visual'))
            ->assertOk()
            ->assertSee('Leituras biométricas no período')
            ->assertSee('Oxigénio')
            ->assertSee('98 %');

        $csv = $this->actingAs($patient)
            ->get(route('dashboard.export.csv'))
            ->streamedContent();

        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
    }

    public function test_pausing_schedule_prunes_todays_pending_doses_and_deleting_med_removes_orphan_schedule(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id]);
        $scheduleService = app(ScheduleService::class);
        $schedule = $scheduleService->create($nucleus, [
            'label' => 'Noite',
            'medication_ids' => [$med->id],
            'times_to_take' => ['21:00'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => now()->toDateString(),
        ]);

        $this->assertDatabaseCount('dose_logs', 1);

        $scheduleService->update($schedule, ['is_active' => false]);
        $this->assertDatabaseCount('dose_logs', 0);

        $this->actingAs($patient)
            ->delete(route('inventory.destroy', $med))
            ->assertRedirect(route('inventory.index'));

        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    }

    public function test_late_night_dose_crossing_midnight_transitions_to_missed(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 6, 23, 50, 0, config('app.timezone')));

        try {
            [$patient, $nucleus] = $this->createPatientNucleus();
            NucleusConfig::factory()->create([
                'nucleus_id' => $nucleus->id,
                'notification_interval_minutes' => 10,
                'notification_retries' => 2,
            ]);

            $med = Medication::factory()->create(['nucleus_id' => $nucleus->id]);
            $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => false]);
            $dose = DoseLog::factory()->create([
                'nucleus_id' => $nucleus->id,
                'schedule_id' => $schedule->id,
                'medication_id' => $med->id,
                'scheduled_for' => now(),
                'status' => DoseStatus::Pending,
            ]);

            $this->artisan('doses:dispatch-due')->assertSuccessful();
            $this->assertSame(1, $dose->fresh()->reminder_count);

            Carbon::setTestNow(Carbon::create(2026, 12, 7, 0, 5, 0, config('app.timezone')));
            $this->artisan('doses:dispatch-due')->assertSuccessful();
            $this->assertSame(2, $dose->fresh()->reminder_count);

            Carbon::setTestNow(Carbon::create(2026, 12, 7, 0, 20, 0, config('app.timezone')));
            $this->artisan('doses:dispatch-due')->assertSuccessful();
            $this->assertSame(DoseStatus::Missed, $dose->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_medication_expiring_today_is_not_marked_expired(): void
    {
        $med = new Medication([
            'total_quantity' => 10,
            'min_quantity' => 5,
            'expiry_date' => now()->toDateString(),
        ]);

        $this->assertSame(MedicationStatus::Normal, $med->computeStatus());
    }

    public function test_partial_metric_config_updates_validate_cleanly_without_500(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();
        $metric = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'min_limit' => 90,
            'max_limit' => 100,
        ]);

        // Valid max_limit-only update succeeds
        $this->actingAs($patient)
            ->patch(route('metrics.update', $metric), ['max_limit' => 110])
            ->assertRedirect(route('metrics.create'));
        $this->assertSame(110.0, (float) $metric->fresh()->max_limit);

        // Invalid min_limit-only update returns validation error, not 500
        $this->actingAs($patient)
            ->from(route('metrics.create'))
            ->patch(route('metrics.update', $metric), ['min_limit' => 150])
            ->assertRedirect(route('metrics.create'))
            ->assertSessionHasErrors('max_limit');
    }

    public function test_ssrf_urls_are_blocked_for_external_channels_and_basic_cannot_read_channels(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        foreach ([
            'http://127.0.0.1:8080/hook',
            'http://169.254.169.254/latest/meta-data/',
            'http://localhost/internal',
        ] as $unsafeUrl) {
            $this->actingAs($patient)
                ->from(route('settings.channels.index'))
                ->post(route('settings.channels.store'), [
                    'channel_type' => ChannelType::Webhook->value,
                    'address' => $unsafeUrl,
                ])
                ->assertSessionHasErrors('address');
        }

        Channel::factory()->create([
            'nucleus_id' => $nucleus->id,
            'channel_type' => ChannelType::Webhook,
            'address' => 'https://hooks.example.com/secret-path',
        ]);

        $basicCaregiver = User::factory()->caregiver()->create();
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $basicCaregiver->id,
            'permission' => NucleusPermission::Basic,
        ]);

        $export = $this->actingAs($basicCaregiver)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->get(route('settings.export'))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('secret-path', (string) $export);

        Sanctum::actingAs($basicCaregiver);
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/channels")->assertForbidden();
    }

    public function test_non_super_admin_full_member_cannot_promote_or_invite_full_admin(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();
        $fullCaregiver = User::factory()->caregiver()->create();
        $basicCaregiver = User::factory()->caregiver()->create();

        NucleusMember::factory()->full()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $fullCaregiver->id,
            'is_super_admin' => false,
        ]);
        $basicMember = NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $basicCaregiver->id,
            'permission' => NucleusPermission::Basic,
        ]);

        $this->actingAs($fullCaregiver)
            ->patch(route('nuclei.members.update', [$nucleus, $basicMember]), ['permission' => 'full'])
            ->assertForbidden();

        $this->actingAs($fullCaregiver)
            ->post(route('nuclei.invites.store', $nucleus), ['permission' => 'full'])
            ->assertForbidden();
    }

    public function test_wrong_current_password_shows_portuguese_translation_and_patient_can_resolve_dose_confirmed(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        $this->actingAs($patient)
            ->from(route('settings.profile.edit'))
            ->patch(route('settings.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect(route('settings.profile.edit'));

        $this->actingAs($patient)
            ->get(route('settings.profile.edit'))
            ->assertDontSee('validation.current_password')
            ->assertSee('A palavra-passe atual está incorreta.');

        // Demote patient to Basic to confirm they can still resolve their own DoseConfirmed alert
        $patient->membershipFor($nucleus)?->forceFill(['permission' => NucleusPermission::Basic])->save();

        $notif = NucleusNotification::create([
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::DoseConfirmed,
            'severity' => NotificationSeverity::Info,
            'occurred_at' => now(),
            'message' => 'Toma confirmada.',
            'status' => NotificationStatus::Unread,
        ]);

        $this->actingAs($patient)
            ->patch(route('notifications.update', $notif), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertSame(NotificationStatus::Resolved, $notif->fresh()->status);
    }

    public function test_long_webhook_failure_message_is_truncated_for_mysql_strict_mode_and_offline_json_replay(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        $longUrl = 'https://hooks.example.com/'.str_repeat('a', 215);
        $channel = Channel::factory()->create([
            'nucleus_id' => $nucleus->id,
            'channel_type' => ChannelType::Webhook,
            'address' => $longUrl,
        ]);
        $notif = NucleusNotification::factory()->alert()->create(['nucleus_id' => $nucleus->id]);

        (new SendExternalChannelAlertJob($channel, $notif))->failed(new RuntimeException('Connection refused'));

        $failureNotif = NucleusNotification::where('event_type', NotificationType::ChannelFailure->value)->latest('id')->firstOrFail();
        $this->assertLessThanOrEqual(255, mb_strlen($failureNotif->message));

        // Offline JSON confirmation with client timestamp
        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id, 'total_quantity' => 10]);
        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => false]);
        $dose = DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => now()->subHour(),
            'status' => DoseStatus::Pending,
        ]);

        $clientTime = now()->subMinutes(10)->toIso8601String();
        $this->actingAs($patient)
            ->postJson(route('doses.confirm', $dose), ['confirmed_at' => $clientTime])
            ->assertOk()
            ->assertJsonPath('status', DoseStatus::Confirmed->value);

        // confirmScheduleConsumption prioritizes Missed over Confirmed
        $missedDose = DoseLog::factory()->missed()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => now()->subMinutes(5),
        ]);

        $confirmed = app(ConsumptionService::class)->confirmScheduleConsumption($nucleus, $schedule, $patient);
        $this->assertSame($missedDose->id, $confirmed->id);
        $this->assertSame(DoseStatus::Confirmed, $missedDose->fresh()->status);
    }

    public function test_web_edit_uis_notification_type_filter_and_profile_health_fields_work(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        // Profile renders & persists birth_date and conditions
        $this->actingAs($patient)
            ->get(route('settings.profile.edit'))
            ->assertOk()
            ->assertSee('name="birth_date"', false)
            ->assertSee('name="conditions"', false);

        $this->actingAs($patient)
            ->patch(route('settings.profile.update'), [
                'name' => $patient->name,
                'email' => $patient->email,
                'phone' => $patient->phone,
                'birth_date' => '1955-06-10',
                'conditions' => 'Hipertensão controlada',
            ])
            ->assertRedirect(route('settings.profile.edit'));

        $this->assertSame('1955-06-10', $patient->fresh()->birth_date?->toDateString());
        $this->assertSame('Hipertensão controlada', $patient->fresh()->conditions);

        // UC5 zero-medications inline quick-add modal on /regimes/novo
        $this->actingAs($patient)
            ->get(route('schedules.create'))
            ->assertOk()
            ->assertSee('+ Novo medicamento')
            ->assertSee('Adicionar medicamento ao inventário');

        // Inventory renders full edit modals for medications & schedules
        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id, 'name' => 'Antigo Nome']);
        $schedule = app(ScheduleService::class)->create($nucleus, [
            'label' => 'Manhã',
            'medication_ids' => [$med->id],
            'times_to_take' => ['08:00'],
            'week_days' => [1, 2, 3],
            'start_date' => now()->toDateString(),
        ]);

        $this->actingAs($patient)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee("edit-med-modal-{$med->id}")
            ->assertSee("edit-schedule-modal-{$schedule->id}");

        $this->actingAs($patient)
            ->patch(route('inventory.update', $med), [
                'name' => 'Novo Nome 500mg',
                'dosage_quantity' => 2,
                'unit_type' => 'comprimidos',
                'total_quantity' => 30,
                'min_quantity' => 6,
                'description' => 'Após refeição',
            ])
            ->assertRedirect(route('inventory.index'));

        $this->assertSame('Novo Nome 500mg', $med->fresh()->name);

        // Metrics page renders edit modal
        $metric = MetricConfig::factory()->create(['nucleus_id' => $nucleus->id, 'metric_type' => 'Glicemia']);
        $this->actingAs($patient)
            ->get(route('metrics.create'))
            ->assertOk()
            ->assertSee("edit-metric-{$metric->id}");

        // Notification type filter
        NucleusNotification::create([
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::LowStock,
            'severity' => NotificationSeverity::Warning,
            'occurred_at' => now(),
            'message' => 'Alerta stock baixo filtrado',
            'status' => NotificationStatus::Unread,
        ]);
        NucleusNotification::create([
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::DeviceOffline,
            'severity' => NotificationSeverity::Critical,
            'occurred_at' => now(),
            'message' => 'Alerta dispositivo offline filtrado',
            'status' => NotificationStatus::Unread,
        ]);

        $this->actingAs($patient)
            ->get(route('notifications.index', ['type' => NotificationType::LowStock->value]))
            ->assertOk()
            ->assertSee('Alerta stock baixo filtrado')
            ->assertDontSee('Alerta dispositivo offline filtrado');
    }

    public function test_new_rest_api_parity_endpoints_and_architecture_evolution_doc(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();
        $caregiver = User::factory()->caregiver()->create();
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $caregiver->id,
        ]);

        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id]);
        $activeSchedule = app(ScheduleService::class)->create($nucleus, [
            'label' => 'Ativo',
            'medication_ids' => [$med->id],
            'times_to_take' => ['09:00'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => now()->toDateString(),
            'is_active' => true,
        ]);
        $pausedSchedule = Schedule::factory()->create([
            'nucleus_id' => $nucleus->id,
            'label' => 'Pausado',
            'is_active' => false,
        ]);

        $metric = MetricConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => 'Oxigénio',
            'unit' => '%',
            'min_limit' => 94,
            'max_limit' => 100,
        ]);
        MetricRecord::factory()->create([
            'nucleus_id' => $nucleus->id,
            'patient_id' => $patient->id,
            'metric_config_id' => $metric->id,
            'value' => 91,
            'unit' => '%',
            'is_irregular' => true,
            'recorded_at' => now()->subMinutes(10),
        ]);

        Sanctum::actingAs($patient);

        // Schedules active filter + PATCH update
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/schedules?active=1")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/schedules/{$activeSchedule->id}", [
            'label' => 'Ativo Atualizado',
        ])->assertOk()->assertJsonPath('data.label', 'Ativo Atualizado');

        // Metrics records + PATCH + DELETE
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/metrics/records?irregular=1")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/metrics/{$metric->id}", ['min_limit' => 92])
            ->assertOk()
            ->assertJsonPath('data.min_limit', 92);

        $this->deleteJson("/api/v1/nuclei/{$nucleus->id}/metrics/{$metric->id}")
            ->assertNoContent();

        // DELETE member endpoint
        $this->deleteJson("/api/v1/nuclei/{$nucleus->id}/members/{$caregiver->id}")
            ->assertNoContent();
        $this->assertNull($caregiver->fresh()->membershipFor($nucleus));

        // Block 14 evolution doc exists
        $docPath = base_path('docs/ARCHITECTURE_EVOLUTION.md');
        $this->assertFileExists($docPath);
        $docContent = (string) file_get_contents($docPath);
        $this->assertStringContainsString('UC1', $docContent);
        $this->assertStringContainsString('caregiverBasic@cuidadordigital.store', $docContent);

        // Ensure pausedSchedule variable is referenced cleanly
        $this->assertFalse($pausedSchedule->is_active);
    }

    /**
     * @return array{0: User, 1: Nucleus}
     */
    private function createPatientNucleus(string $name = 'Núcleo de Teste'): array
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'name' => $name,
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        return [$patient, $nucleus];
    }
}
