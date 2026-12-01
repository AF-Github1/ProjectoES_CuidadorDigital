<?php

namespace Tests\Feature\Authorization;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCannotRentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_access_cart_or_checkout_routes_and_gets_403_with_message(): void
    {
        $unit = Equipment::factory()->create();

        $admins = [
            Admin::factory()->full()->create(),
            Admin::factory()->partial()->create(),
            Admin::factory()->readOnly()->create(),
        ];

        foreach ($admins as $admin) {
            $this->actingAs($admin, 'admin')
                ->get(route('cart.index'))
                ->assertStatus(403)
                ->assertSee('Contas de administração não podem efetuar alugueres.');

            $this->actingAs($admin, 'admin')
                ->post(route('cart.add', $unit))
                ->assertStatus(403)
                ->assertSee('Contas de administração não podem efetuar alugueres.');

            $this->actingAs($admin, 'admin')
                ->get(route('checkout.create'))
                ->assertStatus(403)
                ->assertSee('Contas de administração não podem efetuar alugueres.');

            $this->actingAs($admin, 'admin')
                ->post(route('checkout.store'), [
                    'from' => now()->addDays(2)->toDateString(),
                    'until' => now()->addDays(4)->toDateString(),
                ])
                ->assertStatus(403)
                ->assertSee('Contas de administração não podem efetuar alugueres.');
        }
    }

    public function test_client_can_access_cart_route(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client, 'client')
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Carrinho de aluguer');
    }

    public function test_guest_is_redirected_to_login_from_cart_and_checkout(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->get(route('checkout.create'))->assertRedirect(route('login'));
    }

    public function test_custom_404_error_page_renders(): void
    {
        $this->get('/pagina-inexistente-404')
            ->assertStatus(404)
            ->assertSee('Página não encontrada');
    }
}
