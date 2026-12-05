<?php

namespace Tests\Feature\Authorization;

use App\Enums\NucleusPermission;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class NucleusPolicyMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_four_tier_permission_matrix_is_strictly_enforced(): void
    {
        $patient = User::factory()->patient()->create();
        $superAdminCaregiver = User::factory()->caregiver()->create();
        $fullAdmin = User::factory()->caregiver()->create();
        $editor = User::factory()->caregiver()->create();
        $basicCaregiver = User::factory()->caregiver()->create();
        $outsider = User::factory()->caregiver()->create();

        // Nucleus where the patient has basic permission and a caregiver is Super Admin
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $superAdminCaregiver->id,
        ]);

        $superMember = NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $superAdminCaregiver->id,
        ]);
        $fullMember = NucleusMember::factory()->full()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $fullAdmin->id,
        ]);
        $editMember = NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $editor->id,
        ]);
        $basicCaregiverMember = NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $basicCaregiver->id,
            'permission' => NucleusPermission::Basic,
        ]);
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
            'permission' => NucleusPermission::Basic,
        ]);

        // Outsider: denied everything
        $this->assertFalse(Gate::forUser($outsider)->allows('view', $nucleus));
        $this->assertFalse(Gate::forUser($outsider)->allows('confirmDose', $nucleus));
        $this->assertFalse(Gate::forUser($outsider)->allows('manageMedications', $nucleus));
        $this->assertFalse(Gate::forUser($outsider)->allows('delete', $nucleus));

        // Basic Caregiver: view only (read-only)
        $this->assertTrue(Gate::forUser($basicCaregiver)->allows('view', $nucleus));
        $this->assertFalse(Gate::forUser($basicCaregiver)->allows('confirmDose', $nucleus));
        $this->assertFalse(Gate::forUser($basicCaregiver)->allows('interactOwnDoseNotification', $nucleus));
        $this->assertFalse(Gate::forUser($basicCaregiver)->allows('resolveNotification', $nucleus));
        $this->assertFalse(Gate::forUser($basicCaregiver)->allows('manageMedications', $nucleus));
        $this->assertFalse(Gate::forUser($basicCaregiver)->allows('manageConfig', $nucleus));

        // Basic Patient: can view and confirm own dose / interact with own dose alerts, cannot manage
        $this->assertTrue(Gate::forUser($patient)->allows('view', $nucleus));
        $this->assertTrue(Gate::forUser($patient)->allows('confirmDose', $nucleus));
        $this->assertTrue(Gate::forUser($patient)->allows('interactOwnDoseNotification', $nucleus));
        $this->assertFalse(Gate::forUser($patient)->allows('resolveNotification', $nucleus));
        $this->assertFalse(Gate::forUser($patient)->allows('manageMedications', $nucleus));
        $this->assertFalse(Gate::forUser($patient)->allows('manageSchedules', $nucleus));
        $this->assertFalse(Gate::forUser($patient)->allows('createInvite', $nucleus));

        // Editor: can manage meds/schedules/channels/metrics, confirm dose, resolve notifications; cannot config/invite/manage members
        $this->assertTrue(Gate::forUser($editor)->allows('view', $nucleus));
        $this->assertTrue(Gate::forUser($editor)->allows('confirmDose', $nucleus));
        $this->assertTrue(Gate::forUser($editor)->allows('resolveNotification', $nucleus));
        $this->assertTrue(Gate::forUser($editor)->allows('manageMedications', $nucleus));
        $this->assertTrue(Gate::forUser($editor)->allows('manageSchedules', $nucleus));
        $this->assertTrue(Gate::forUser($editor)->allows('manageChannels', $nucleus));
        $this->assertTrue(Gate::forUser($editor)->allows('manageMetrics', $nucleus));
        $this->assertFalse(Gate::forUser($editor)->allows('manageConfig', $nucleus));
        $this->assertFalse(Gate::forUser($editor)->allows('createInvite', $nucleus));
        $this->assertFalse(Gate::forUser($editor)->allows('manageMember', [$nucleus, $basicCaregiverMember]));
        $this->assertFalse(Gate::forUser($editor)->allows('delete', $nucleus));

        // Full Admin: can config, invite, manage basic/edit; cannot manage full/super_admin, transfer, or delete
        $this->assertTrue(Gate::forUser($fullAdmin)->allows('manageConfig', $nucleus));
        $this->assertTrue(Gate::forUser($fullAdmin)->allows('createInvite', $nucleus));
        $this->assertTrue(Gate::forUser($fullAdmin)->allows('manageMember', [$nucleus, $basicCaregiverMember]));
        $this->assertTrue(Gate::forUser($fullAdmin)->allows('manageMember', [$nucleus, $editMember]));
        $this->assertFalse(Gate::forUser($fullAdmin)->allows('manageMember', [$nucleus, $superMember]));
        $this->assertFalse(Gate::forUser($fullAdmin)->allows('manageMember', [$nucleus, $fullMember]));
        $this->assertFalse(Gate::forUser($fullAdmin)->allows('transferSuperAdmin', [$nucleus, $editMember]));
        $this->assertFalse(Gate::forUser($fullAdmin)->allows('delete', $nucleus));

        // Another full admin cannot be managed by fullAdmin, but CAN be managed by Super Admin
        $otherFullUser = User::factory()->caregiver()->create();
        $otherFullMember = NucleusMember::factory()->full()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $otherFullUser->id,
        ]);
        $this->assertFalse(Gate::forUser($fullAdmin)->allows('manageMember', [$nucleus, $otherFullMember]));
        $this->assertTrue(Gate::forUser($superAdminCaregiver)->allows('manageMember', [$nucleus, $otherFullMember]));

        // Super Admin: can manage full admins, transfer Super Admin, and delete nucleus
        $this->assertTrue(Gate::forUser($superAdminCaregiver)->allows('manageMember', [$nucleus, $fullMember]));
        $this->assertTrue(Gate::forUser($superAdminCaregiver)->allows('transferSuperAdmin', [$nucleus, $fullMember]));
        $this->assertFalse(Gate::forUser($superAdminCaregiver)->allows('transferSuperAdmin', [$nucleus, $superMember]));
        $this->assertTrue(Gate::forUser($superAdminCaregiver)->allows('delete', $nucleus));
    }

    public function test_cross_nucleus_idor_attempts_receive_403(): void
    {
        $ownerA = User::factory()->patient()->create();
        $nucleusA = Nucleus::factory()->create(['patient_id' => $ownerA->id, 'super_admin_id' => $ownerA->id]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleusA->id, 'user_id' => $ownerA->id]);

        $ownerB = User::factory()->patient()->create();
        $nucleusB = Nucleus::factory()->create(['patient_id' => $ownerB->id, 'super_admin_id' => $ownerB->id]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleusB->id, 'user_id' => $ownerB->id]);

        $this->actingAs($ownerA)
            ->post(route('nuclei.invites.store', $nucleusB), ['permission' => 'basic'])
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->delete(route('nuclei.destroy', $nucleusB))
            ->assertForbidden();
    }
}
