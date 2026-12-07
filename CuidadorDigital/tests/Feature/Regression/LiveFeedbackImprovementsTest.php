<?php

namespace Tests\Feature\Regression;

use App\Enums\NotificationStatus;
use App\Enums\NucleusPermission;
use App\Models\InviteLink;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LiveFeedbackImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_caregiver_with_single_nucleus_never_auto_enters_and_lands_on_nuclei_hub(): void
    {
        $patient = User::factory()->patient()->create(['name' => 'Teresa Vieira']);
        $caregiver = User::factory()->caregiver()->create([
            'name' => 'João Pereira',
            'email' => 'cuidador.unico@cuidadordigital.store',
            'password' => 'password123',
        ]);

        $nucleus = Nucleus::factory()->create([
            'name' => 'Núcleo da Teresa',
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $patient->id]);
        NucleusMember::factory()->edit()->create(['nucleus_id' => $nucleus->id, 'user_id' => $caregiver->id]);

        // Logging in as caregiver ALWAYS redirects to the Nuclei List Hub, never directly into the nucleus
        $this->post('/login', [
            'email' => 'cuidador.unico@cuidadordigital.store',
            'password' => 'password123',
        ])->assertRedirect(route('nuclei.index'));

        $this->assertNull(session('active_nucleus_id'));

        // Nuclei hub lists the associated nucleus with an explicit enter button
        $this->get(route('nuclei.index'))
            ->assertOk()
            ->assertSee('Núcleo da Teresa')
            ->assertSee('Teresa Vieira')
            ->assertSee('Entrar no núcleo');

        // Visiting /inicio without explicitly selecting a nucleus still shows the list hub, never auto-enters
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Núcleo da Teresa')
            ->assertSee('Entrar no núcleo')
            ->assertDontSee('Doses de hoje');

        // Explicitly choosing the nucleus enters it
        $this->post(route('nucleus.switch'), ['nucleus_id' => $nucleus->id])
            ->assertRedirect(route('home'));

        $this->assertSame($nucleus->id, session('active_nucleus_id'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Doses de hoje');
    }

    public function test_basic_patient_has_simplified_ui_without_settings_and_super_admin_can_manage_patient_account(): void
    {
        $patient = User::factory()->patient()->create([
            'name' => 'Maria Utente',
            'email' => 'maria.utente@cuidadordigital.store',
            'phone' => '+351 961 111 222',
            'password' => 'antiga123',
        ]);
        $caregiverSuperAdmin = User::factory()->caregiver()->create([
            'name' => 'Carlos Gestor',
            'email' => 'carlos.gestor@cuidadordigital.store',
        ]);

        $nucleus = Nucleus::factory()->create([
            'name' => 'Núcleo da Maria',
            'patient_id' => $patient->id,
            'super_admin_id' => $caregiverSuperAdmin->id,
        ]);
        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $caregiverSuperAdmin->id,
        ]);
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
            'permission' => NucleusPermission::Basic,
            'is_super_admin' => false,
        ]);

        // Basic patient sidebar hides Definições and exposes Terminar Sessão directly
        $this->actingAs($patient)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Início')
            ->assertSee('Terminar Sessão')
            ->assertDontSee(route('settings.index'), false);

        // Basic patient cannot directly edit own profile/credentials
        $this->actingAs($patient)
            ->get(route('settings.profile.edit'))
            ->assertForbidden();

        // Non-super-admin cannot access Super Admin patient account panel
        $this->actingAs($patient)
            ->get(route('settings.patient-account.edit'))
            ->assertForbidden();

        // Super Admin sees dedicated sidebar link and can configure all patient account + nucleus settings
        $this->actingAs($caregiverSuperAdmin)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Gerir conta do utente');

        $this->actingAs($caregiverSuperAdmin)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->get(route('settings.patient-account.edit'))
            ->assertOk()
            ->assertSee('Gestão da conta do utente e núcleo')
            ->assertSee('Maria Utente');

        $this->actingAs($caregiverSuperAdmin)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->patch(route('settings.patient-account.update'), [
                'name' => 'Maria Silva Atualizada',
                'email' => 'maria.nova@cuidadordigital.store',
                'phone' => '+351 961 333 444',
                'birth_date' => '1950-03-15',
                'conditions' => 'Hipertensão arterial',
                'new_password' => 'novasegura123',
                'new_password_confirmation' => 'novasegura123',
                'patient_permission' => 'edit',
                'nucleus_name' => 'Núcleo Familiar Silva',
                'notification_interval_minutes' => 15,
                'notification_retries' => 4,
            ])
            ->assertRedirect(route('settings.patient-account.edit'));

        $patient->refresh();
        $nucleus->refresh();
        $this->assertSame('Maria Silva Atualizada', $patient->name);
        $this->assertSame('maria.nova@cuidadordigital.store', $patient->email);
        $this->assertSame('1950-03-15', $patient->birth_date?->toDateString());
        $this->assertSame('Hipertensão arterial', $patient->conditions);
        $this->assertTrue(Hash::check('novasegura123', $patient->password));
        $this->assertSame(NucleusPermission::Edit, $patient->permissionIn($nucleus));
        $this->assertSame('Núcleo Familiar Silva', $nucleus->name);
        $this->assertSame(15, $nucleus->config->fresh()->notification_interval_minutes);
    }

    public function test_dashboard_places_priority_notifications_before_charts_and_supports_ajax_single_and_bulk_actions(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $patient->id]);

        $alert1 = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'message' => 'Alerta urgente 1',
            'status' => NotificationStatus::Unread,
        ]);
        $alert2 = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'message' => 'Alerta urgente 2',
            'status' => NotificationStatus::Unread,
        ]);
        $alert3 = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'message' => 'Alerta urgente 3',
            'status' => NotificationStatus::Unread,
        ]);

        // Dashboard renders Priority Alerts section BEFORE the charts
        $html = $this->actingAs($patient)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->getContent();

        $alertsPos = strpos((string) $html, 'Alertas e notificações prioritárias');
        $chartPos = strpos((string) $html, 'Tomas por dia');
        $this->assertNotFalse($alertsPos);
        $this->assertNotFalse($chartPos);
        $this->assertLessThan($chartPos, $alertsPos);

        // Single notification resolve via AJAX JSON returns 200 with updated unread_count (no reload)
        $this->actingAs($patient)
            ->patchJson(route('notifications.update', $alert1), ['status' => 'resolved'])
            ->assertOk()
            ->assertJsonPath('status', 'resolved')
            ->assertJsonPath('unread_count', 2);

        // Bulk resolve multiple notifications via AJAX JSON
        $this->actingAs($patient)
            ->patchJson(route('notifications.bulk-update'), [
                'action' => 'resolve',
                'notification_ids' => [$alert2->id, $alert3->id],
            ])
            ->assertOk()
            ->assertJsonPath('action', 'resolve')
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(NotificationStatus::Resolved, $alert2->fresh()->status);
        $this->assertSame(NotificationStatus::Resolved, $alert3->fresh()->status);

        // Bulk clear selected notifications via AJAX JSON
        $this->actingAs($patient)
            ->patchJson(route('notifications.bulk-update'), [
                'action' => 'clear',
                'notification_ids' => [$alert1->id, $alert2->id],
            ])
            ->assertOk()
            ->assertJsonPath('action', 'clear');

        $this->assertDatabaseMissing('notifications', ['id' => $alert1->id]);
        $this->assertDatabaseMissing('notifications', ['id' => $alert2->id]);
        $this->assertDatabaseHas('notifications', ['id' => $alert3->id]);
    }

    public function test_medication_opened_at_is_hidden_for_tablets_and_ajax_quick_add_works_in_schedules(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $patient->id]);

        // Create medication page does NOT define opened_at upfront; instead captures physical package instances
        $this->actingAs($patient)
            ->get(route('inventory.create'))
            ->assertOk()
            ->assertDontSee('name="opened_at"', false)
            ->assertSee('Embalagens / instâncias físicas incluídas')
            ->assertSee('N.º de embalagens');

        // Schedules page shows "+ Novo medicamento" modal trigger even when medications already exist
        Medication::factory()->create(['nucleus_id' => $nucleus->id, 'name' => 'Existente 500mg']);
        $this->actingAs($patient)
            ->get(route('schedules.create'))
            ->assertOk()
            ->assertSee('+ Novo medicamento')
            ->assertSee('schedule-quick-add-med-modal');

        // AJAX POST /inventario returns 201 JSON payload so schedule form appends without reload
        $medResp = $this->actingAs($patient)
            ->postJson(route('inventory.store'), [
                'name' => 'Xarope Tosse',
                'dosage_quantity' => 5,
                'unit_type' => 'ml',
                'total_quantity' => 150,
                'min_quantity' => 25,
            ])
            ->assertCreated()
            ->assertJsonPath('medication.name', 'Xarope Tosse')
            ->assertJsonPath('medication.unit_type', 'ml');

        $medId = $medResp->json('medication.id');

        // AJAX schedule store & pause toggle return JSON
        $schedResp = $this->actingAs($patient)
            ->postJson(route('schedules.store'), [
                'label' => 'Regime Xarope',
                'medication_ids' => [$medId],
                'times_to_take' => ['09:00'],
                'week_days' => [0, 1, 2, 3, 4, 5, 6],
                'start_date' => now()->toDateString(),
            ])
            ->assertCreated();

        $schedule = Schedule::findOrFail($schedResp->json('schedule_id'));
        $this->actingAs($patient)
            ->patchJson(route('schedules.update', $schedule), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('is_active', false);
    }

    public function test_registration_exposes_invite_code_field_rejects_invalid_codes_and_legal_pages_are_gdpr_compliant(): void
    {
        RateLimiter::clear('register:127.0.0.1');

        $nucleus = Nucleus::factory()->create(['name' => 'Núcleo Convidado']);
        $invite = InviteLink::factory()->create([
            'nucleus_id' => $nucleus->id,
            'permission' => NucleusPermission::Edit,
        ]);

        // Registration page renders optional invite code input directly
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Código de convite (opcional)')
            ->assertSee('CD-XXXX-XXXX');

        // Invalid invite code returns validation error and does NOT create an orphan account
        $this->from(route('register'))
            ->post(route('register.store'), [
                'role' => 'caregiver',
                'name' => 'Cuidador Inválido',
                'email' => 'invalido@cuidadordigital.store',
                'phone' => '+351 968 000 111',
                'password' => 'segredo123',
                'password_confirmation' => 'segredo123',
                'invite_token' => 'CD-0000-0000',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('invite_token');

        $this->assertDatabaseMissing('users', ['email' => 'invalido@cuidadordigital.store']);

        // Valid CD-XXXX-XXXX code creates account already linked to nucleus in 1 step
        $this->post(route('register.store'), [
            'role' => 'caregiver',
            'name' => 'Cuidador Com Código',
            'email' => 'com.codigo@cuidadordigital.store',
            'phone' => '+351 968 000 222',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'invite_token' => $invite->code,
        ])->assertRedirect(route('home'));

        $caregiver = User::where('email', 'com.codigo@cuidadordigital.store')->firstOrFail();
        $this->assertSame(NucleusPermission::Edit, $caregiver->permissionIn($nucleus));

        // EU GDPR & MDR disclosures are present on legal pages
        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Regulamento (UE) 2016/679')
            ->assertSee('Lei n.º 58/2019')
            ->assertSee('Art. 9.º')
            ->assertSee('CNPD')
            ->assertSee('eu-north-1');

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('Regulamento (UE) 2017/745')
            ->assertSee('112')
            ->assertSee('SNS 24');
    }
}
