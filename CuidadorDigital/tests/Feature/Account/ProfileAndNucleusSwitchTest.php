<?php

namespace Tests\Feature\Account;

use App\Enums\NucleusPermission;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileAndNucleusSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->caregiver()->create([
            'name' => 'Nome Antigo',
            'email' => 'antigo@cuidadordigital.store',
            'password' => 'password123',
        ]);

        $this->actingAs($user)
            ->get('/definicoes/perfil')
            ->assertOk();

        $this->actingAs($user)
            ->patch('/definicoes/perfil', [
                'name' => 'Nome Atualizado',
                'email' => 'atualizado@cuidadordigital.store',
                'phone' => '+351 966 123 456',
                'birth_date' => '1982-05-10',
                'conditions' => 'Sem condições registadas',
            ])
            ->assertRedirect(route('settings.profile.edit'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('Nome Atualizado', $user->name);
        $this->assertSame('atualizado@cuidadordigital.store', $user->email);

        $this->actingAs($user)
            ->patch('/definicoes/palavra-passe', [
                'current_password' => 'password123',
                'password' => 'novasegura123',
                'password_confirmation' => 'novasegura123',
            ])
            ->assertRedirect(route('settings.profile.edit'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('novasegura123', $user->fresh()->password));
    }

    public function test_user_can_switch_active_nucleus_only_for_nuclei_they_belong_to(): void
    {
        $caregiver = User::factory()->caregiver()->create();
        $nucleusA = Nucleus::factory()->create(['name' => 'Núcleo A']);
        $nucleusB = Nucleus::factory()->create(['name' => 'Núcleo B']);
        $nucleusOutsider = Nucleus::factory()->create(['name' => 'Núcleo Externo']);

        NucleusMember::factory()->create([
            'nucleus_id' => $nucleusA->id,
            'user_id' => $caregiver->id,
            'permission' => NucleusPermission::Basic,
        ]);
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleusB->id,
            'user_id' => $caregiver->id,
            'permission' => NucleusPermission::Edit,
        ]);

        $this->actingAs($caregiver)
            ->post('/nucleo/selecionar', ['nucleus_id' => $nucleusB->id])
            ->assertRedirect(route('home'));

        $this->assertSame($nucleusB->id, session('active_nucleus_id'));

        $this->actingAs($caregiver)
            ->get('/inicio')
            ->assertOk()
            ->assertSee('Núcleo B');

        $this->actingAs($caregiver)
            ->post('/nucleo/selecionar', ['nucleus_id' => $nucleusOutsider->id])
            ->assertForbidden();

        $this->assertSame($nucleusB->id, session('active_nucleus_id'));
    }
}
