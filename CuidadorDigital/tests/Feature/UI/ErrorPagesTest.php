<?php

namespace Tests\Feature\UI;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_page_renders_in_portuguese_with_home_link(): void
    {
        $response = $this->get('/rota-que-nao-existe-404');

        $response->assertStatus(404);
        $response->assertSee('Página não encontrada');
        $response->assertSee('Voltar à página inicial');
    }
}
