<?php

namespace Tests\Feature\Rental;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_add_remove_clear_and_header_shows_count(): void
    {
        $client = Client::factory()->create();
        $specA = Specification::factory()->create(['name' => 'Mini Escavadora', 'brand' => 'Kubota', 'time_price' => 110.00]);
        $specB = Specification::factory()->create(['name' => 'Gerador 30kVA', 'brand' => 'Himoinsa', 'time_price' => 85.00]);
        $unitA = Equipment::factory()->create(['cat_code' => $specA->cat_code]);
        $unitB = Equipment::factory()->create(['cat_code' => $specB->cat_code]);

        $this->actingAs($client, 'client')
            ->post(route('cart.add', $unitA))
            ->assertRedirect(route('cart.index'));

        $this->actingAs($client, 'client')
            ->post(route('cart.add', $unitB))
            ->assertRedirect(route('cart.index'));

        $response = $this->actingAs($client, 'client')->get(route('cart.index'));
        $response->assertStatus(200);
        $response->assertSee('Mini Escavadora Kubota');
        $response->assertSee('Gerador 30kVA Himoinsa');
        $response->assertSee('195,00 €');

        // Header badge reflects count = 2
        $home = $this->actingAs($client, 'client')->get(route('home'));
        $home->assertStatus(200);
        $home->assertSeeInOrder(['Carrinho', '2']);

        // Remove unitA
        $this->actingAs($client, 'client')
            ->delete(route('cart.remove', $unitA))
            ->assertRedirect(route('cart.index'));

        $this->assertSame([$unitB->pin], session('cart'));

        $afterRemove = $this->actingAs($client, 'client')->get(route('cart.index'));
        $afterRemove->assertDontSee('Mini Escavadora Kubota');
        $afterRemove->assertSee('Gerador 30kVA Himoinsa');

        // Clear cart
        $this->actingAs($client, 'client')
            ->delete(route('cart.clear'))
            ->assertRedirect(route('cart.index'));

        $afterClear = $this->actingAs($client, 'client')->get(route('cart.index'));
        $afterClear->assertSee('O seu carrinho está vazio');
    }

    public function test_adding_same_pin_twice_stores_it_only_once(): void
    {
        $client = Client::factory()->create();
        $unit = Equipment::factory()->create();

        $this->actingAs($client, 'client')->post(route('cart.add', $unit));
        $this->actingAs($client, 'client')->post(route('cart.add', $unit));

        $this->assertSame([$unit->pin], session('cart'));
    }

    public function test_guest_is_redirected_to_login_from_cart_and_returns_via_intended(): void
    {
        $client = Client::factory()->create([
            'email' => 'carrinho@demo.pt',
            'password' => 'password',
        ]);

        $this->get(route('cart.index'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => 'carrinho@demo.pt',
            'password' => 'password',
        ])->assertRedirect(route('cart.index'));

        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_admin_gets_403_on_cart_routes(): void
    {
        $admin = Admin::factory()->full()->create();
        $unit = Equipment::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('cart.index'))
            ->assertStatus(403);

        $this->actingAs($admin, 'admin')
            ->post(route('cart.add', $unit))
            ->assertStatus(403);
    }
}
