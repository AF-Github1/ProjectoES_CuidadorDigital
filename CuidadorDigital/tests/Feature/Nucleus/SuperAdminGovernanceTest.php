<?php

namespace Tests\Feature\Nucleus;

use App\Enums\NucleusPermission;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminGovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_transfer_role_and_loses_super_admin_privileges(): void
    {
        $oldSuper = User::factory()->patient()->create();
        $newSuper = User::factory()->caregiver()->create();

        $nucleus = Nucleus::factory()->create([
            'patient_id' => $oldSuper->id,
            'super_admin_id' => $oldSuper->id,
        ]);

        $oldMember = NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $oldSuper->id,
        ]);
        $newMember = NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $newSuper->id,
        ]);

        $this->actingAs($oldSuper)
            ->from('/inicio')
            ->post(route('nuclei.super-admin.transfer', [$nucleus, $newMember]))
            ->assertRedirect('/inicio')
            ->assertSessionHas('status');

        $nucleus->refresh();
        $oldMember->refresh();
        $newMember->refresh();

        $this->assertSame($newSuper->id, $nucleus->super_admin_id);
        $this->assertFalse($oldMember->is_super_admin);
        $this->assertSame(NucleusPermission::Full, $oldMember->permission);
        $this->assertTrue($newMember->is_super_admin);
        $this->assertSame(NucleusPermission::Full, $newMember->permission);

        // Old super admin can no longer delete the nucleus
        $this->actingAs($oldSuper)
            ->delete(route('nuclei.destroy', $nucleus))
            ->assertForbidden();
    }

    public function test_only_super_admin_can_delete_nucleus(): void
    {
        $superAdmin = User::factory()->patient()->create();
        $fullAdmin = User::factory()->caregiver()->create();

        $nucleus = Nucleus::factory()->create([
            'patient_id' => $superAdmin->id,
            'super_admin_id' => $superAdmin->id,
        ]);

        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $superAdmin->id,
        ]);
        NucleusMember::factory()->full()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $fullAdmin->id,
        ]);

        $this->actingAs($fullAdmin)
            ->delete(route('nuclei.destroy', $nucleus))
            ->assertForbidden();

        $this->assertDatabaseHas('nuclei', ['id' => $nucleus->id]);

        $this->actingAs($superAdmin)
            ->delete(route('nuclei.destroy', $nucleus))
            ->assertRedirect(route('home'));

        $this->assertDatabaseMissing('nuclei', ['id' => $nucleus->id]);
    }
}
