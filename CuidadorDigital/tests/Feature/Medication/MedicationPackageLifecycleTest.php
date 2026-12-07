<?php

namespace Tests\Feature\Medication;

use App\Enums\MedicationPackageStatus;
use App\Enums\NotificationType;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\MedicationPackage;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use App\Services\ConsumptionService;
use App\Services\MedicationService;
use App\Services\ScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicationPackageLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_medication_creates_sealed_unopened_instances_and_regime_start_auto_opens_most_recent(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        // Add medication with 2 boxes of 10 pills each -> both sealed, opened_at = null
        $this->actingAs($patient)
            ->post(route('inventory.store'), [
                'name' => 'Paracetamol 500mg',
                'dosage_quantity' => 1,
                'unit_type' => 'comprimidos',
                'package_type' => 'caixa',
                'package_count' => 2,
                'quantity_per_package' => 10,
                'min_quantity' => 4,
                'expiry_date' => now()->addYear()->toDateString(),
            ])
            ->assertRedirect(route('inventory.index'));

        $med = Medication::where('name', 'Paracetamol 500mg')->with('packages')->firstOrFail();
        $this->assertSame(20.0, $med->total_quantity);
        $this->assertNull($med->opened_at);
        $this->assertCount(2, $med->packages);

        $firstPkg = $med->packages->sortBy('id')->first();
        $mostRecentPkg = $med->packages->sortByDesc('id')->first();
        $this->assertSame(MedicationPackageStatus::Sealed, $firstPkg->status);
        $this->assertSame(MedicationPackageStatus::Sealed, $mostRecentPkg->status);
        $this->assertNull($firstPkg->opened_at);
        $this->assertNull($mostRecentPkg->opened_at);

        // Creating an active schedule starting today automatically opens the MOST RECENT sealed package only
        app(ScheduleService::class)->create($nucleus, [
            'label' => 'Diário',
            'medication_ids' => [$med->id],
            'times_to_take' => ['09:00'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => now()->toDateString(),
        ]);

        $this->assertSame(MedicationPackageStatus::Open, $mostRecentPkg->fresh()->status);
        $this->assertNotNull($mostRecentPkg->fresh()->opened_at);
        $this->assertSame(MedicationPackageStatus::Sealed, $firstPkg->fresh()->status);
        $this->assertNull($firstPkg->fresh()->opened_at);
        $this->assertSame(now()->toDateString(), $med->fresh()->opened_at?->toDateString());
    }

    public function test_emptying_current_package_automatically_opens_next_package_in_queue(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        $med = app(MedicationService::class)->create($nucleus, [
            'name' => 'Xarope Infantil',
            'dosage_quantity' => 5,
            'unit_type' => 'ml',
            'package_type' => 'frasco',
            'package_count' => 2,
            'quantity_per_package' => 10,
            'min_quantity' => 5,
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        $schedule = app(ScheduleService::class)->create($nucleus, [
            'label' => 'Manhã e Noite',
            'medication_ids' => [$med->id],
            'times_to_take' => ['08:00', '20:00'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => now()->toDateString(),
        ]);

        $packages = $med->packages()->orderBy('id')->get();
        $queuedBottle = $packages[0];
        $activeBottle = $packages[1];

        $this->assertSame(MedicationPackageStatus::Open, $activeBottle->status);
        $this->assertSame(MedicationPackageStatus::Sealed, $queuedBottle->status);

        $doses = DoseLog::where('schedule_id', $schedule->id)->orderBy('scheduled_for')->get();
        $consumption = app(ConsumptionService::class);

        // First dose (5 ml): active bottle goes from 10 -> 5, queued stays sealed
        $consumption->confirmDose($doses[0], $patient, 5.0);
        $this->assertSame(5.0, $activeBottle->fresh()->remaining_quantity);
        $this->assertSame(MedicationPackageStatus::Open, $activeBottle->fresh()->status);
        $this->assertSame(MedicationPackageStatus::Sealed, $queuedBottle->fresh()->status);
        $this->assertSame(15.0, $med->fresh()->total_quantity);

        // Second dose (5 ml): active bottle reaches 0 -> marked empty & next bottle auto-opens!
        $consumption->confirmDose($doses[1], $patient, 5.0);
        $this->assertSame(0.0, $activeBottle->fresh()->remaining_quantity);
        $this->assertSame(MedicationPackageStatus::Empty, $activeBottle->fresh()->status);
        $this->assertSame(MedicationPackageStatus::Open, $queuedBottle->fresh()->status);
        $this->assertNotNull($queuedBottle->fresh()->opened_at);
        $this->assertSame(10.0, $queuedBottle->fresh()->remaining_quantity);
        $this->assertSame(10.0, $med->fresh()->total_quantity);
    }

    public function test_open_shelf_life_alerts_use_three_months_for_liquids_creams_and_one_year_for_pills(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        // 1. Cream opened 4 months ago -> MUST alert (threshold is 3 months)
        $cream = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Creme Dermico',
            'unit_type' => 'creme',
            'expiry_date' => now()->addYear()->toDateString(),
        ]);
        MedicationPackage::factory()->create([
            'medication_id' => $cream->id,
            'label' => 'Bisnaga #1',
            'package_type' => 'bisnaga',
            'status' => MedicationPackageStatus::Open,
            'opened_at' => now()->subMonths(4)->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        // 2. Eye drops opened 2 months ago -> must NOT alert yet (< 3 months)
        $eyeDrops = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Colírio Suave',
            'unit_type' => 'colírio',
            'expiry_date' => now()->addYear()->toDateString(),
        ]);
        MedicationPackage::factory()->create([
            'medication_id' => $eyeDrops->id,
            'label' => 'Conta-gotas #1',
            'package_type' => 'conta-gotas',
            'status' => MedicationPackageStatus::Open,
            'opened_at' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        // 3. Pills opened 4 months ago -> must NOT alert yet (< 1 year)
        $pillsFresh = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Comprimidos Recentes',
            'unit_type' => 'comprimidos',
            'expiry_date' => now()->addYear()->toDateString(),
        ]);
        MedicationPackage::factory()->create([
            'medication_id' => $pillsFresh->id,
            'label' => 'Caixa #1',
            'package_type' => 'caixa',
            'status' => MedicationPackageStatus::Open,
            'opened_at' => now()->subMonths(4)->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        // 4. Pills opened 13 months ago -> MUST alert (> 1 year)
        $pillsOld = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Comprimidos Antigos',
            'unit_type' => 'comprimidos',
            'expiry_date' => now()->addYear()->toDateString(),
        ]);
        MedicationPackage::factory()->create([
            'medication_id' => $pillsOld->id,
            'label' => 'Caixa #1',
            'package_type' => 'caixa',
            'status' => MedicationPackageStatus::Open,
            'opened_at' => now()->subMonths(13)->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        $this->artisan('medications:check-expiry')->assertSuccessful();

        $messages = $nucleus->notifications()
            ->where('event_type', NotificationType::MedicationOpenTooLong->value)
            ->pluck('message')
            ->all();

        $joined = implode(' | ', $messages);
        $this->assertStringContainsString('Creme Dermico (Bisnaga #1) está aberta há mais de 3 meses', $joined);
        $this->assertStringContainsString('Comprimidos Antigos (Caixa #1) está aberta há mais de 1 ano', $joined);
        $this->assertStringNotContainsString('Colírio Suave', $joined);
        $this->assertStringNotContainsString('Comprimidos Recentes', $joined);
    }

    public function test_user_can_add_more_packages_and_forcibly_edit_any_instance_state(): void
    {
        [$patient, $nucleus] = $this->createPatientNucleus();

        $med = app(MedicationService::class)->create($nucleus, [
            'name' => 'Ibuprofeno 400mg',
            'dosage_quantity' => 1,
            'unit_type' => 'comprimidos',
            'package_type' => 'caixa',
            'package_count' => 1,
            'quantity_per_package' => 20,
            'min_quantity' => 5,
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        // Add 2 more sealed boxes via AJAX endpoint
        $this->actingAs($patient)
            ->postJson(route('inventory.packages.store', $med), [
                'package_type' => 'caixa',
                'package_count' => 2,
                'initial_quantity' => 15,
                'expiry_date' => now()->addMonths(18)->toDateString(),
                'label' => 'Caixa Reserva',
            ])
            ->assertCreated()
            ->assertJsonPath('created_count', 2)
            ->assertJsonPath('medication_total_quantity', 50);

        $this->assertCount(3, $med->fresh()->packages);

        $pkg = $med->packages()->orderByDesc('id')->firstOrFail();

        // Forcibly transition sealed package to open with custom opened_at and remaining quantity
        $customOpened = now()->subDays(5)->toDateString();
        $this->actingAs($patient)
            ->patchJson(route('inventory.packages.update', [$med, $pkg]), [
                'label' => 'Caixa Forçada',
                'status' => MedicationPackageStatus::Open->value,
                'remaining_quantity' => 12,
                'opened_at' => $customOpened,
                'notes' => 'Aberta manualmente',
            ])
            ->assertOk()
            ->assertJsonPath('package.status', 'open')
            ->assertJsonPath('package.remaining_quantity', 12)
            ->assertJsonPath('package.opened_at', $customOpened)
            ->assertJsonPath('medication_total_quantity', 47);

        // Forcibly transition to discarded -> excluded from stock
        $this->actingAs($patient)
            ->patchJson(route('inventory.packages.update', [$med, $pkg]), [
                'status' => MedicationPackageStatus::Discarded->value,
            ])
            ->assertOk()
            ->assertJsonPath('package.status', 'discarded')
            ->assertJsonPath('medication_total_quantity', 35);

        // Delete package instance
        $this->actingAs($patient)
            ->deleteJson(route('inventory.packages.destroy', [$med, $pkg]))
            ->assertOk();

        $this->assertCount(2, $med->fresh()->packages);
    }

    /**
     * @return array{0: User, 1: Nucleus}
     */
    private function createPatientNucleus(): array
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

        return [$patient, $nucleus];
    }
}
