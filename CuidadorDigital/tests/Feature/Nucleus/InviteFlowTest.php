<?php

namespace Tests\Feature\Nucleus;

use App\Enums\NucleusPermission;
use App\Models\InviteLink;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class InviteFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_admin_can_generate_invite_link_and_code(): void
    {
        $admin = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create(['patient_id' => $admin->id, 'super_admin_id' => $admin->id]);
        NucleusMember::factory()->superAdmin()->create(['nucleus_id' => $nucleus->id, 'user_id' => $admin->id]);

        $response = $this->actingAs($admin)
            ->from('/inicio')
            ->post(route('nuclei.invites.store', $nucleus), [
                'permission' => 'edit',
                'expires_in_hours' => 24,
            ]);

        $response->assertRedirect('/inicio')
            ->assertSessionHas('created_invite_code')
            ->assertSessionHas('created_invite_url');

        $invite = InviteLink::where('nucleus_id', $nucleus->id)->firstOrFail();
        $this->assertSame(NucleusPermission::Edit, $invite->permission);
        $this->assertStringStartsWith('CD-', $invite->code);
        $this->assertSame(64, strlen($invite->token));
    }

    public function test_editor_cannot_generate_invite(): void
    {
        $editor = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create(['nucleus_id' => $nucleus->id, 'user_id' => $editor->id]);

        $this->actingAs($editor)
            ->post(route('nuclei.invites.store', $nucleus), ['permission' => 'basic'])
            ->assertForbidden();

        $this->assertDatabaseCount('invite_links', 0);
    }

    public function test_caregiver_can_accept_valid_invite_once_and_reuse_fails(): void
    {
        $nucleus = Nucleus::factory()->create();
        $invite = InviteLink::factory()->create([
            'nucleus_id' => $nucleus->id,
            'permission' => NucleusPermission::Edit,
        ]);

        $caregiver1 = User::factory()->caregiver()->create();
        $caregiver2 = User::factory()->caregiver()->create();

        $this->actingAs($caregiver1)
            ->get(route('invites.show', ['token' => $invite->token]))
            ->assertOk()
            ->assertSee($nucleus->name);

        $this->actingAs($caregiver1)
            ->post(route('invites.accept', ['token' => $invite->token]))
            ->assertRedirect(route('home'));

        $this->assertSame(NucleusPermission::Edit, $caregiver1->permissionIn($nucleus));
        $this->assertTrue($invite->fresh()->isUsed());

        // Second caregiver attempting to reuse the same invite must fail cleanly
        $this->actingAs($caregiver2)
            ->from('/inicio')
            ->post(route('invites.accept', ['token' => $invite->token]))
            ->assertRedirect('/inicio')
            ->assertSessionHas('error');

        $this->assertNull($caregiver2->membershipFor($nucleus));
    }

    public function test_expired_invite_is_rejected(): void
    {
        $nucleus = Nucleus::factory()->create();
        $invite = InviteLink::factory()->expired()->create(['nucleus_id' => $nucleus->id]);
        $caregiver = User::factory()->caregiver()->create();

        $this->actingAs($caregiver)
            ->from('/inicio')
            ->post(route('invites.accept-code'), ['code' => $invite->code])
            ->assertRedirect('/inicio')
            ->assertSessionHas('error');

        $this->assertNull($caregiver->membershipFor($nucleus));
    }

    public function test_caregiver_registering_with_invite_token_joins_nucleus_automatically(): void
    {
        RateLimiter::clear('register:127.0.0.1');

        $nucleus = Nucleus::factory()->create(['name' => 'Núcleo Familiar']);
        $invite = InviteLink::factory()->create([
            'nucleus_id' => $nucleus->id,
            'permission' => NucleusPermission::Full,
        ]);

        $response = $this->post('/registo', [
            'role' => 'caregiver',
            'name' => 'Novo Cuidador',
            'email' => 'convidado@cuidadordigital.store',
            'phone' => '+351 967 888 999',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'invite_token' => $invite->token,
        ]);

        $response->assertRedirect(route('home'));

        $user = User::where('email', 'convidado@cuidadordigital.store')->firstOrFail();
        $this->assertSame(NucleusPermission::Full, $user->permissionIn($nucleus));
        $this->assertSame($nucleus->id, session('active_nucleus_id'));
        $this->assertTrue($invite->fresh()->isUsed());
    }
}
