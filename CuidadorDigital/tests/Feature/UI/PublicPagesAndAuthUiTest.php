<?php

namespace Tests\Feature\UI;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesAndAuthUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_brand_and_auth_ctas(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Cuidador Digital')
            ->assertSee('A sua medicação sempre em dia')
            ->assertSee('Criar conta')
            ->assertSee('Já tenho conta');
    }

    public function test_register_page_renders_role_cards_and_validation_errors(): void
    {
        $this->get('/registo')
            ->assertOk()
            ->assertSee('Quem vai usar a app?')
            ->assertSee('Utente')
            ->assertSee('Tomo medicação')
            ->assertSee('Cuidador')
            ->assertSee('Acompanho alguém')
            ->assertSee('Termos de Utilização')
            ->assertSee('Política de Privacidade');

        User::factory()->create(['email' => 'dup@cuidadordigital.store']);

        $this->followingRedirects()
            ->from('/registo')
            ->post('/registo', [
                'role' => 'patient',
                'name' => 'Teste',
                'email' => 'dup@cuidadordigital.store',
                'phone' => '+351 911 222 333',
                'password' => 'segredo123',
                'password_confirmation' => 'outro123',
            ])
            ->assertOk()
            ->assertSee('Este email já tem conta. Inicie sessão.')
            ->assertSee('As palavras-passe não coincidem.');
    }

    public function test_login_page_renders_and_links_to_password_reset(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Iniciar sessão')
            ->assertSee('Bem-vindo de volta')
            ->assertSee('Esqueci-me da palavra-passe')
            ->assertSee(route('password.request'), false);
    }

    public function test_terms_privacy_and_about_pages_render_ok(): void
    {
        $this->get('/termos')
            ->assertOk()
            ->assertSee('Termos de Utilização');

        $this->get('/privacidade')
            ->assertOk()
            ->assertSee('Política de Privacidade');

        $this->get('/sobre')
            ->assertOk()
            ->assertSee('Sobre a Aplicação');
    }
}
