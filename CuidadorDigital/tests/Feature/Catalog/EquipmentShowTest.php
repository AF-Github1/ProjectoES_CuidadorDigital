<?php

namespace Tests\Feature\Catalog;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Models\StatusRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentShowTest extends TestCase
{
    use RefreshDatabase;

    private function createEquipmentWithSpec(float $dailyPrice = 100.00): Equipment
    {
        $category = Category::factory()->create(['name' => 'Escavadoras']);
        $warehouse = Location::factory()->warehouse()->create(['name' => 'Armazém Ponta Delgada']);
        $spec = Specification::factory()->create([
            'name' => 'EC-220',
            'brand' => 'Volvo',
            'weight' => 22500.00,
            'dimension' => '9.7m x 2.9m x 3.0m',
            'consumption_type' => 'Diesel',
            'time_price' => $dailyPrice,
            'description' => 'Escavadora de rastos para terraplenagem pesada.',
        ]);

        return Equipment::factory()->create([
            'cat_code' => $spec->cat_code,
            'id_category' => $category->id_category,
            'id_location' => $warehouse->id_location,
        ]);
    }

    public function test_guest_sees_details_pricing_and_login_to_rent_cta_and_sets_intended_url(): void
    {
        $equipment = $this->createEquipmentWithSpec(100.00);

        $response = $this->get(route('catalog.show', $equipment));

        $response->assertStatus(200);
        $response->assertSee('EC-220 Volvo');
        $response->assertSee('100,00 €');
        $response->assertSee('630,00 €'); // weekly: 7 * 100 * 0.90
        $response->assertSee('2.100,00 €'); // monthly: 28 * 100 * 0.75
        $response->assertSee('Entrar para alugar');
        $response->assertDontSee('Adicionar ao carrinho');
        $response->assertDontSee('Histórico do equipamento');
        $response->assertSessionHas('url.intended', route('catalog.show', $equipment));
    }

    public function test_client_sees_add_to_cart_and_never_sees_other_clients_names(): void
    {
        $equipment = $this->createEquipmentWithSpec(120.00);
        $viewerClient = Client::factory()->create(['name' => 'Cliente Atual']);
        $otherClient = Client::factory()->create(['name' => 'Segredo Privado Lda']);

        $rental = RentalRecord::factory()->create([
            'id_user' => $otherClient->id_user,
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->addDays(4)->toDateString(),
            'max_return_date' => now()->addDays(8)->toDateString(),
        ]);
        $rental->equipment()->attach($equipment->pin);

        $response = $this->actingAs($viewerClient, 'client')
            ->get(route('catalog.show', $equipment));

        $response->assertStatus(200);
        $response->assertSee('Adicionar ao carrinho');
        $response->assertSee('Verificar disponibilidade');
        $response->assertSee(now()->addDays(4)->format('d/m/Y'));
        $response->assertSee(now()->addDays(8)->format('d/m/Y'));
        $response->assertDontSee('Entrar para alugar');
        $response->assertDontSee('Histórico do equipamento');
        $response->assertDontSee('Segredo Privado Lda');
    }

    public function test_admin_sees_no_rent_panel_but_sees_history_with_client_name(): void
    {
        $equipment = $this->createEquipmentWithSpec(150.00);
        $fullAdmin = Admin::factory()->full()->create();
        $readOnlyAdmin = Admin::factory()->readOnly()->create();
        $renter = Client::factory()->create(['name' => 'Construtora Atlântico']);

        $rental = RentalRecord::factory()->create([
            'id_user' => $renter->id_user,
            'order_status' => RentalStatus::Returned,
            'rental_date' => now()->subDays(10)->toDateString(),
            'max_return_date' => now()->subDays(5)->toDateString(),
            'return_date' => now()->subDays(5)->toDateString(),
            'price' => 900.00,
        ]);
        $rental->equipment()->attach($equipment->pin);

        StatusRecord::factory()->create([
            'pin' => $equipment->pin,
            'status' => 'Manutenção',
            'start_date' => now()->subDays(3),
            'end_date' => now()->subDay(),
            'reason' => 'Revisão hidráulica preventiva',
        ]);

        $fullResponse = $this->actingAs($fullAdmin, 'admin')
            ->get(route('catalog.show', $equipment));

        $fullResponse->assertStatus(200);
        $fullResponse->assertSee('Histórico do equipamento');
        $fullResponse->assertSee('Construtora Atlântico');
        $fullResponse->assertSee('Revisão hidráulica preventiva');
        $fullResponse->assertSee('Editar');
        $fullResponse->assertDontSee('Adicionar ao carrinho');
        $fullResponse->assertDontSee('Entrar para alugar');
        $fullResponse->assertDontSee('Verificar disponibilidade');

        $readOnlyResponse = $this->actingAs($readOnlyAdmin, 'admin')
            ->get(route('catalog.show', $equipment));

        $readOnlyResponse->assertStatus(200);
        $readOnlyResponse->assertSee('Histórico do equipamento');
        $readOnlyResponse->assertSee('Construtora Atlântico');
        $readOnlyResponse->assertDontSee('Editar equipamento');
    }

    public function test_availability_check_shows_unavailable_for_blocked_range_and_quote_for_free_range(): void
    {
        $equipment = $this->createEquipmentWithSpec(100.00);
        $client = Client::factory()->create();

        $blockedRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->addDays(3)->toDateString(),
            'max_return_date' => now()->addDays(7)->toDateString(),
        ]);
        $blockedRental->equipment()->attach($equipment->pin);

        $blockedResponse = $this->actingAs($client, 'client')
            ->get(route('catalog.show', [
                'equipment' => $equipment,
                'from' => now()->addDays(5)->toDateString(),
                'until' => now()->addDays(9)->toDateString(),
            ]));

        $blockedResponse->assertStatus(200);
        $blockedResponse->assertSee('Indisponível para o período selecionado');
        $blockedResponse->assertDontSee('Estimativa (sem entrega)');

        // Free 7-day range: 7 * 100 = 700, 10% discount = 70, total = 630
        $freeResponse = $this->actingAs($client, 'client')
            ->get(route('catalog.show', [
                'equipment' => $equipment,
                'from' => now()->addDays(15)->toDateString(),
                'until' => now()->addDays(21)->toDateString(),
            ]));

        $freeResponse->assertStatus(200);
        $freeResponse->assertSee('Disponível de');
        $freeResponse->assertSee('7 dias');
        $freeResponse->assertSee('Estimativa (sem entrega)');
        $freeResponse->assertSee('630,00 €');
    }

    public function test_unknown_pin_returns_404(): void
    {
        $this->get('/equipamentos/999999')->assertStatus(404);
        $this->get('/equipamentos/not-a-number')->assertStatus(404);
    }

    public function test_guest_login_after_visiting_equipment_returns_to_equipment_page(): void
    {
        $equipment = $this->createEquipmentWithSpec(100.00);
        $client = Client::factory()->create([
            'email' => 'retorno@demo.pt',
            'password' => 'password',
        ]);

        $this->get(route('catalog.show', $equipment))->assertStatus(200);

        $loginResponse = $this->post(route('login.store'), [
            'email' => 'retorno@demo.pt',
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('catalog.show', $equipment));
        $this->assertAuthenticatedAs($client, 'client');
    }
}
