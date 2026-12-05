<?php

namespace Tests\Feature\Medication;

use App\Enums\DoseStatus;
use App\Enums\MedicationStatus;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\NucleusPermission;
use App\Events\DoseConfirmedEvent;
use App\Events\LowStockDetectedEvent;
use App\Events\OutOfStockDetectedEvent;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class DoseConsumptionAndLowStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_basic_patient_can_confirm_own_dose_and_basic_caregiver_receives_403(): void
    {
        Event::fake([DoseConfirmedEvent::class, LowStockDetectedEvent::class, OutOfStockDetectedEvent::class]);

        $patient = User::factory()->patient()->create(['name' => 'Teresa Vieira']);
        $basicCaregiver = User::factory()->caregiver()->create();
        $superAdmin = User::factory()->caregiver()->create();

        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $superAdmin->id,
        ]);
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
            'permission' => NucleusPermission::Basic,
        ]);
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $basicCaregiver->id,
            'permission' => NucleusPermission::Basic,
        ]);

        $med = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'name' => 'Ben-u-ron 1000 mg',
            'dosage_quantity' => 1.0,
            'total_quantity' => 10.0,
            'min_quantity' => 5.0,
        ]);
        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id]);
        $schedule->medications()->attach($med->id, ['dose_quantity' => 1.0]);

        $doseLog = DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $med->id,
            'scheduled_for' => now()->setTime(8, 30),
        ]);

        $pendingAlert = NucleusNotification::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'dose_log_id' => $doseLog->id,
            'event_type' => NotificationType::DoseReminder,
            'status' => NotificationStatus::Pending,
        ]);

        // Basic caregiver cannot confirm
        $this->actingAs($basicCaregiver)
            ->post(route('doses.confirm', $doseLog))
            ->assertForbidden();

        // Basic patient CAN confirm own dose
        $this->actingAs($patient)
            ->from('/inicio')
            ->post(route('doses.confirm', $doseLog))
            ->assertRedirect('/inicio')
            ->assertSessionHas('status');

        $this->assertSame(DoseStatus::Confirmed, $doseLog->fresh()->status);
        $this->assertSame(9.0, $med->fresh()->total_quantity);
        $this->assertSame(NotificationStatus::Resolved, $pendingAlert->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'dose_log_id' => $doseLog->id,
            'event_type' => NotificationType::DoseConfirmed->value,
        ]);

        Event::assertDispatched(DoseConfirmedEvent::class);
        Event::assertNotDispatched(LowStockDetectedEvent::class);
        Event::assertNotDispatched(OutOfStockDetectedEvent::class);

        // Double confirmation is idempotent and does NOT double-deduct stock
        $this->actingAs($patient)
            ->from('/inicio')
            ->post(route('doses.confirm', $doseLog))
            ->assertRedirect('/inicio');

        $this->assertSame(9.0, $med->fresh()->total_quantity);
    }

    public function test_low_stock_and_out_of_stock_events_are_dispatched_on_thresholds(): void
    {
        Event::fake([DoseConfirmedEvent::class, LowStockDetectedEvent::class, OutOfStockDetectedEvent::class]);

        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        // Low-stock trigger: 6 -> 5 (min_quantity = 5)
        $lowMed = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'dosage_quantity' => 1.0,
            'total_quantity' => 6.0,
            'min_quantity' => 5.0,
        ]);
        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id]);
        $schedule->medications()->attach($lowMed->id, ['dose_quantity' => 1.0]);
        $lowDose = DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $lowMed->id,
            'scheduled_for' => now()->setTime(10, 0),
        ]);

        $this->actingAs($patient)->post(route('doses.confirm', $lowDose))->assertRedirect();

        $this->assertSame(5.0, $lowMed->fresh()->total_quantity);
        $this->assertSame(MedicationStatus::LowStock, $lowMed->fresh()->status);
        Event::assertDispatched(LowStockDetectedEvent::class, fn ($event) => $event->medication->id === $lowMed->id);

        // Out-of-stock trigger: 1 -> 0
        $outMed = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'dosage_quantity' => 1.0,
            'total_quantity' => 1.0,
            'min_quantity' => 5.0,
            'status' => MedicationStatus::LowStock,
        ]);
        $schedule->medications()->attach($outMed->id, ['dose_quantity' => 1.0]);
        $outDose = DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $outMed->id,
            'scheduled_for' => now()->setTime(14, 0),
        ]);

        $this->actingAs($patient)->post(route('doses.confirm', $outDose))->assertRedirect();

        $this->assertSame(0.0, $outMed->fresh()->total_quantity);
        $this->assertSame(MedicationStatus::OutOfStock, $outMed->fresh()->status);
        Event::assertDispatched(OutOfStockDetectedEvent::class, fn ($event) => $event->medication->id === $outMed->id);
    }
}
