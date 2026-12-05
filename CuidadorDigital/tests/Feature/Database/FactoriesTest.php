<?php

namespace Tests\Feature\Database;

use App\Enums\DoseStatus;
use App\Enums\MedicationStatus;
use App\Enums\NotificationStatus;
use App\Enums\UserRole;
use App\Models\Channel;
use App\Models\DoseLog;
use App\Models\InviteLink;
use App\Models\Location;
use App\Models\LocationRecord;
use App\Models\Medication;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_domain_factories_and_states_persist_cleanly(): void
    {
        $patient = User::factory()->patient()->create();
        $caregiver = User::factory()->caregiver()->create();

        $this->assertSame(UserRole::Patient, $patient->role);
        $this->assertSame(UserRole::Caregiver, $caregiver->role);

        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);

        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $patient->id]);
        NucleusMember::factory()->edit()->create(['nucleus_id' => $nucleus->id, 'user_id' => $caregiver->id]);

        $inviteValid = InviteLink::factory()->create(['nucleus_id' => $nucleus->id]);
        $inviteExpired = InviteLink::factory()->expired()->create(['nucleus_id' => $nucleus->id]);
        $inviteUsed = InviteLink::factory()->used($caregiver)->create(['nucleus_id' => $nucleus->id]);

        $this->assertTrue($inviteValid->isValid());
        $this->assertTrue($inviteExpired->isExpired());
        $this->assertTrue($inviteUsed->isUsed());

        Channel::factory()->create(['nucleus_id' => $nucleus->id]);
        Channel::factory()->webhook()->create(['nucleus_id' => $nucleus->id]);

        $medNormal = Medication::factory()->create(['nucleus_id' => $nucleus->id]);
        $medLow = Medication::factory()->lowStock()->create(['nucleus_id' => $nucleus->id]);
        $medOut = Medication::factory()->outOfStock()->create(['nucleus_id' => $nucleus->id]);
        $medExpired = Medication::factory()->expired()->create(['nucleus_id' => $nucleus->id]);

        $this->assertSame(MedicationStatus::Normal, $medNormal->status);
        $this->assertSame(MedicationStatus::LowStock, $medLow->status);
        $this->assertSame(MedicationStatus::OutOfStock, $medOut->status);
        $this->assertSame(MedicationStatus::Expired, $medExpired->status);

        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id]);

        $dosePending = DoseLog::factory()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $medNormal->id,
            'scheduled_for' => now()->setTime(8, 0),
        ]);
        $doseConfirmed = DoseLog::factory()->confirmed($patient)->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $medNormal->id,
            'scheduled_for' => now()->setTime(12, 0),
        ]);
        $doseMissed = DoseLog::factory()->missed()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $medNormal->id,
            'scheduled_for' => now()->setTime(16, 0),
        ]);

        $this->assertSame(DoseStatus::Pending, $dosePending->status);
        $this->assertSame(DoseStatus::Confirmed, $doseConfirmed->status);
        $this->assertSame(DoseStatus::Missed, $doseMissed->status);

        $metricConfig = MetricConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        $recordNormal = MetricRecord::factory()->create([
            'nucleus_id' => $nucleus->id,
            'patient_id' => $patient->id,
            'metric_config_id' => $metricConfig->id,
        ]);
        $recordIrregular = MetricRecord::factory()->irregular()->create([
            'nucleus_id' => $nucleus->id,
            'patient_id' => $patient->id,
            'metric_config_id' => $metricConfig->id,
        ]);

        $this->assertFalse($recordNormal->is_irregular);
        $this->assertTrue($recordIrregular->is_irregular);

        $location = Location::factory()->create();
        LocationRecord::factory()->create([
            'location_id' => $location->id,
            'patient_id' => $patient->id,
            'nucleus_id' => $nucleus->id,
        ]);

        $notifAlert = NucleusNotification::factory()->alert()->create(['nucleus_id' => $nucleus->id]);
        $notifResolved = NucleusNotification::factory()->resolved($caregiver)->create(['nucleus_id' => $nucleus->id]);

        $this->assertTrue($notifAlert->event_type->isAlert());
        $this->assertSame(NotificationStatus::Resolved, $notifResolved->status);
    }
}
