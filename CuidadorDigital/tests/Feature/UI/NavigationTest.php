<?php

namespace Tests\Feature\UI;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_login_register_but_not_cart_or_admin_nav_or_academic_footer(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Entrar');
        $response->assertSee('Registar');
        $response->assertSee('id="back-to-top"', false);
        $response->assertDontSee('Carrinho');
        $response->assertDontSee('Registo de ações');
        $response->assertDontSee('Administradores');
        $response->assertDontSee('Projeto académico');
        $response->assertDontSee('Universidade dos Açores');
    }

    public function test_client_sees_name_logout_and_cart_but_not_admin_nav(): void
    {
        $client = Client::factory()->create(['name' => 'Joana Ferreira']);

        $response = $this->actingAs($client, 'client')->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Joana Ferreira');
        $response->assertSee('Terminar sessão');
        $response->assertSee('Carrinho');
        $response->assertDontSee('Registo de ações');
    }

    public function test_full_admin_sees_admin_nav_including_admins_link_and_never_sees_cart(): void
    {
        $admin = Admin::factory()->full()->create(['name' => 'Administrador Total']);

        $response = $this->actingAs($admin, 'admin')->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Administração');
        $response->assertSee('Painel de administração');
        $response->assertSee('Administrador Total');
        $response->assertSee('Administradores');
        $response->assertSee('Registo de ações');
        $response->assertDontSee('Carrinho');
    }

    public function test_read_only_admin_does_not_see_administradores_or_cart(): void
    {
        $admin = Admin::factory()->readOnly()->create(['name' => 'Auditor Leitura']);

        $response = $this->actingAs($admin, 'admin')->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Administração');
        $response->assertSee('Registo de ações');
        $response->assertDontSee('Administradores');
        $response->assertDontSee('Carrinho');
    }
}
