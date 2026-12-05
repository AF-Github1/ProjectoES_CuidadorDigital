<?php

namespace Tests\Unit\Models;

use App\Enums\NucleusPermission;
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

class RelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_and_nucleus_relationships_and_helpers(): void
    {
        $patient = User::factory()->patient()->create(['name' => 'Teresa Vieira']);
        $caregiver = User::factory()->caregiver()->create(['name' => 'Ana Silva']);

        $this->assertTrue($patient->isPatient());
        $this->assertFalse($patient->isCaregiver());
        $this->assertSame('TV', $patient->initials());
        $this->assertSame('AS', $caregiver->initials());

        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
            'device_api_token' => '',
        ]);

        $this->assertNotEmpty($nucleus->device_api_token);
        $this->assertSame($patient->id, $nucleus->patient->id);
        $this->assertSame($patient->id, $nucleus->superAdmin->id);
        $this->assertSame($nucleus->id, $patient->ownedPatientNucleus->id);

        $superMember = NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);
        $editMember = NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $caregiver->id,
        ]);

        $this->assertSame('Super admin', $superMember->permissionLabel());
        $this->assertSame('Edição', $editMember->permissionLabel());
        $this->assertTrue($patient->isSuperAdminOf($nucleus));
        $this->assertFalse($caregiver->isSuperAdminOf($nucleus));
        $this->assertSame(NucleusPermission::Edit, $caregiver->permissionIn($nucleus));
        $this->assertCount(2, $nucleus->members);
        $this->assertCount(2, $nucleus->users);
        $this->assertCount(1, $caregiver->nuclei);
    }

    public function test_domain_entity_relationships_and_helpers(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);

        $config = NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        $this->assertSame($nucleus->id, $config->nucleus->id);
        $this->assertSame($config->id, $nucleus->config->id);

        $validInvite = InviteLink::factory()->create(['nucleus_id' => $nucleus->id, 'created_by' => $patient->id]);
        $expiredInvite = InviteLink::factory()->expired()->create(['nucleus_id' => $nucleus->id]);
        $usedInvite = InviteLink::factory()->used($patient)->create(['nucleus_id' => $nucleus->id]);

        $this->assertTrue($validInvite->isValid());
        $this->assertFalse($expiredInvite->isValid());
        $this->assertTrue($expiredInvite->isExpired());
        $this->assertFalse($usedInvite->isValid());
        $this->assertTrue($usedInvite->isUsed());
        $this->assertSame($patient->id, $validInvite->creator->id);
        $this->assertSame($patient->id, $usedInvite->usedByUser->id);

        $channel = Channel::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => true]);
        Channel::factory()->create(['nucleus_id' => $nucleus->id, 'is_active' => false]);
        $this->assertCount(1, Channel::active()->where('nucleus_id', $nucleus->id)->get());
        $this->assertSame($nucleus->id, $channel->nucleus->id);

        $oldMed = Medication::factory()->create([
            'nucleus_id' => $nucleus->id,
            'opened_at' => now()->subYear()->subDay()->toDateString(),
            'total_quantity' => 10,
            'min_quantity' => 5,
        ]);
        $this->assertTrue($oldMed->isOpenTooLong());
        $this->assertSame(50, $oldMed->stockPercentage());

        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id]);
        $schedule->medications()->attach($oldMed->id, ['dose_quantity' => 1.0]);
        $this->assertCount(1, $schedule->medications);
        $this->assertCount(1, $oldMed->schedules);
        $this->assertCount(1, Schedule::activeOn(now())->where('nucleus_id', $nucleus->id)->get());

        $doseLog = DoseLog::factory()->confirmed($patient)->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'medication_id' => $oldMed->id,
        ]);
        $this->assertSame($patient->id, $doseLog->confirmedBy->id);
        $this->assertSame($oldMed->id, $doseLog->medication->id);
        $this->assertSame($schedule->id, $doseLog->schedule->id);

        $metricConfig = MetricConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        $metricRecord = MetricRecord::factory()->irregular()->create([
            'nucleus_id' => $nucleus->id,
            'patient_id' => $patient->id,
            'metric_config_id' => $metricConfig->id,
        ]);
        $this->assertSame($metricConfig->id, $metricRecord->metricConfig->id);
        $this->assertCount(1, $metricConfig->records);

        $location = Location::factory()->create();
        $locationRecord = LocationRecord::factory()->create([
            'location_id' => $location->id,
            'patient_id' => $patient->id,
            'nucleus_id' => $nucleus->id,
        ]);
        $this->assertSame($location->id, $locationRecord->location->id);
        $this->assertCount(1, $location->records);

        $alert = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
            'dose_log_id' => $doseLog->id,
            'metric_config_id' => $metricConfig->id,
        ]);
        $resolved = NucleusNotification::factory()->resolved($patient)->create([
            'nucleus_id' => $nucleus->id,
        ]);
        $this->assertCount(1, NucleusNotification::alerts()->where('nucleus_id', $nucleus->id)->get());
        $this->assertCount(1, NucleusNotification::unresolved()->where('nucleus_id', $nucleus->id)->get());
        $this->assertSame($patient->id, $resolved->resolvedBy->id);
        $this->assertSame($doseLog->id, $alert->doseLog->id);
    }
}
