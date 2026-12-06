<?php

namespace Tests\Feature\Api;

use App\Enums\NucleusPermission;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiNucleiMembersInvitesTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_nuclei_invites_member_permissions_transfer_and_delete(): void
    {
        $superAdmin = User::factory()->patient()->create();
        $fullAdmin = User::factory()->caregiver()->create();
        $invitee = User::factory()->caregiver()->create();

        $nucleus = Nucleus::factory()->create([
            'patient_id' => $superAdmin->id,
            'super_admin_id' => $superAdmin->id,
        ]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $superAdmin->id]);
        NucleusMember::factory()->full()->create(['nucleus_id' => $nucleus->id, 'user_id' => $fullAdmin->id]);

        Sanctum::actingAs($fullAdmin);
        $this->getJson('/api/v1/nuclei')->assertOk()->assertJsonCount(1, 'data');

        $inviteRes = $this->postJson("/api/v1/nuclei/{$nucleus->id}/invites", [
            'permission' => 'edit',
        ])->assertCreated();

        $inviteToken = $inviteRes->json('data.token');

        Sanctum::actingAs($invitee);
        $this->postJson("/api/v1/nuclei/invites/{$inviteToken}/accept")
            ->assertOk()
            ->assertJsonPath('membership.permission', 'edit');

        // Full admin cannot promote to Full, edit another Full admin, or delete nucleus
        Sanctum::actingAs($fullAdmin);
        $this->getJson("/api/v1/nuclei/{$nucleus->id}/members")->assertOk()->assertJsonCount(3, 'data');
        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/members/{$invitee->id}", ['permission' => 'full'])
            ->assertForbidden();

        // Super Admin promotes invitee to Full -> fullAdmin still cannot edit invitee
        Sanctum::actingAs($superAdmin);
        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/members/{$invitee->id}", ['permission' => 'full'])
            ->assertOk()
            ->assertJsonPath('data.permission', 'full');

        Sanctum::actingAs($fullAdmin);
        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/members/{$invitee->id}", ['permission' => 'basic'])
            ->assertForbidden();
        $this->deleteJson("/api/v1/nuclei/{$nucleus->id}")->assertForbidden();

        // Super Admin CAN edit Full admin and transfer Super Admin
        Sanctum::actingAs($superAdmin);
        $this->patchJson("/api/v1/nuclei/{$nucleus->id}/members/{$invitee->id}", ['permission' => 'basic'])
            ->assertOk()
            ->assertJsonPath('data.permission', 'basic');

        $this->postJson("/api/v1/nuclei/{$nucleus->id}/super-admin/transfer", ['user_id' => $fullAdmin->id])
            ->assertOk()
            ->assertJsonPath('super_admin_id', $fullAdmin->id);

        // Old super admin can no longer delete; new super admin CAN
        $this->deleteJson("/api/v1/nuclei/{$nucleus->id}")->assertForbidden();

        Sanctum::actingAs($fullAdmin);
        $this->deleteJson("/api/v1/nuclei/{$nucleus->id}")->assertNoContent();
        $this->assertDatabaseMissing('nuclei', ['id' => $nucleus->id]);
        $this->assertSame(NucleusPermission::Basic, NucleusPermission::from('basic'));
    }
}
