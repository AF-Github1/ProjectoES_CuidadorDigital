<?php

namespace Tests\Feature\UI;

use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_layout_renders_four_primary_nav_tabs_and_user_initials(): void
    {
        $user = User::factory()->patient()->create(['name' => 'Teresa Vieira']);
        $nucleus = Nucleus::factory()->create([
            'name' => 'Núcleo de Teste',
            'patient_id' => $user->id,
            'super_admin_id' => $user->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get('/inicio')
            ->assertOk()
            ->assertSee('Início')
            ->assertSee('Dashboard')
            ->assertSee('Inventário')
            ->assertSee('Definições')
            ->assertSee('TV')
            ->assertSee('Núcleo de Teste');

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/inventario')->assertOk();
        $this->actingAs($user)->get('/definicoes')->assertOk();
    }

    public function test_error_pages_403_and_404_render_with_portuguese_copy(): void
    {
        $this->get('/rota-inexistente-teste')
            ->assertNotFound()
            ->assertSee('Página não encontrada');

        $user = User::factory()->caregiver()->create();
        $otherNucleus = Nucleus::factory()->create();

        $this->actingAs($user)
            ->delete(route('nuclei.destroy', $otherNucleus))
            ->assertForbidden()
            ->assertSee('Acesso negado');
    }
}
