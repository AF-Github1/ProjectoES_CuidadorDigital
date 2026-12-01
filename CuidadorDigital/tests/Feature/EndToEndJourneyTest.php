<?php

namespace Tests\Feature;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Category;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Models\Technician;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_platform_journey_across_guest_client_admins_and_api(): void
    {
        // Seed minimal realistic domain fixtures
        $category = Category::factory()->create(['name' => 'Escavadoras']);
        $warehouse = Location::factory()->warehouse()->create([
            'name' => 'Armazém Ponta Delgada',
            'latitude' => 37.7412,
            'longitude' => -25.6756,
        ]);

        $specA = Specification::factory()->create([
            'name' => 'PC-210',
            'brand' => 'Komatsu',
            'time_price' => 200.00,
            'description' => 'Escavadora pesada',
        ]);
        $specB = Specification::factory()->create([
            'name' => 'KX-057',
            'brand' => 'Kubota',
            'time_price' => 100.00,
            'description' => 'Mini escavadora',
        ]);

        $unitA = Equipment::factory()->create([
            'pin' => 910001,
            'cat_code' => $specA->cat_code,
            'id_category' => $category->id_category,
            'id_location' => $warehouse->id_location,
            'description' => null,
        ]);
        $unitB = Equipment::factory()->create([
            'pin' => 910002,
            'cat_code' => $specB->cat_code,
            'id_category' => $category->id_category,
            'id_location' => $warehouse->id_location,
            'description' => null,
        ]);

        $tech = Technician::factory()->create(['name' => 'Técnico Açores', 'status' => 1]);
        Location::factory()->technicianBase($tech)->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756,
        ]);

        $fullAdmin = Admin::factory()->full()->create([
            'email' => 'e2e.full@demo.pt',
            'password' => 'password',
        ]);
        $partialAdmin = Admin::factory()->partial()->create([
            'email' => 'e2e.partial@demo.pt',
            'password' => 'password',
        ]);
        $readOnlyAdmin = Admin::factory()->readOnly()->create([
            'email' => 'e2e.readonly@demo.pt',
            'password' => 'password',
        ]);

        $from = now()->addDays(2)->toDateString();
        $until = now()->addDays(5)->toDateString();

        // 1. Guest browses / and /equipamentos, filters, views detail
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('PC-210 Komatsu');

        $this->get(route('catalog.index', [
            'category' => $category->id_category,
            'location' => $warehouse->id_location,
            'from' => $from,
            'until' => $until,
        ]))->assertStatus(200)
            ->assertSee('PC-210 Komatsu')
            ->assertSee('KX-057 Kubota');

        $this->get(route('catalog.show', $unitA))
            ->assertStatus(200)
            ->assertSee('Entrar para alugar');

        // 2. Guest registers as a new client, logs out, logs back in
        $this->post(route('register.store'), [
            'name' => 'Cliente Jornada',
            'email' => 'jornada@demo.pt',
            'phone' => '919123456',
            'address' => 'Rua de São Pedro 10',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect(route('client.dashboard'));

        $client = Client::where('email', 'jornada@demo.pt')->firstOrFail();
        $this->assertAuthenticatedAs($client, 'client');

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest('client');

        $this->post(route('login.store'), [
            'email' => 'jornada@demo.pt',
            'password' => 'secret1234',
        ])->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($client, 'client');

        // 3. Client adds 2 units to cart, checks out with a new worksite, pays with dummy form, verifies blocked in catalog
        $this->post(route('cart.add', $unitA))->assertRedirect(route('cart.index'));
        $this->post(route('cart.add', $unitB))->assertRedirect(route('cart.index'));

        $this->post(route('checkout.store'), [
            'from' => $from,
            'until' => $until,
            'destination_mode' => 'new',
            'worksite_name' => 'Obra Jornada',
            'address' => 'Avenida do Mar 50',
            'postal_code' => '9500-100',
            'municipality' => 'Ponta Delgada',
        ])->assertRedirect();

        $rental = RentalRecord::where('id_user', $client->id_user)->latest('id_record')->firstOrFail();
        $this->assertSame(RentalStatus::PendingPayment, $rental->order_status);

        $this->post(route('payment.store', $rental), [
            'card_holder' => 'Cliente Jornada',
            'card_number' => '4242 4242 4242 4242',
            'card_expiry' => now()->addYears(2)->format('m/y'),
            'card_cvc' => '123',
        ])->assertRedirect(route('payment.confirmation', $rental));

        $rental->refresh();
        $this->assertSame(RentalStatus::Reserved, $rental->order_status);

        // Both units are now unavailable in the catalogue for those dates
        $this->get(route('catalog.index', ['from' => $from, 'until' => $until]))
            ->assertStatus(200)
            ->assertDontSee('PC-210 Komatsu')
            ->assertDontSee('KX-057 Kubota');

        // 4. Client requests technical support (assigned to available technician, price 0)
        $this->post(route('client.rentals.support.store', $rental), [
            'support_type' => 'operacao',
            'description' => 'Apoio técnico no arranque inicial da maquinaria em obra.',
            'technicians_requested' => 1,
        ])->assertRedirect(route('client.rentals.show', $rental));

        $supportOrder = Order::where('id_record', $rental->id_record)->where('type', 'support')->firstOrFail();
        $this->assertEqualsWithDelta(0.00, (float) $supportOrder->price, 0.01);
        $this->assertSame($tech->id_technician, $supportOrder->technician);

        // 5. Partial admin logs in, cannot access /carrinho (403), delivers rental (reserved -> active), action logged
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $partialAdmin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('cart.index'))->assertStatus(403);

        $this->post(route('admin.rentals.deliver', $rental))
            ->assertRedirect(route('admin.rentals.show', $rental));

        $rental->refresh();
        $this->assertSame(RentalStatus::Active, $rental->order_status);
        $this->assertDatabaseHas('admin_action_history', ['id_admin' => $partialAdmin->id_admin]);

        // 6. Client extends active rental, verifies updated price/dates & dashboard stats, then returns rental freeing availability
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $client->email,
            'password' => 'secret1234',
        ]);

        $priceBeforeExtend = (float) $rental->price;
        $extendedUntil = now()->addDays(7)->toDateString();

        $this->post(route('client.rentals.extend.store', $rental), [
            'new_until' => $extendedUntil,
            'card_holder' => 'Cliente Jornada',
            'card_number' => '4242 4242 4242 4242',
            'card_expiry' => now()->addYears(2)->format('m/y'),
            'card_cvc' => '123',
        ])->assertRedirect(route('client.rentals.show', $rental));

        $rental->refresh();
        $this->assertSame($extendedUntil, $rental->max_return_date->toDateString());
        $this->assertGreaterThan($priceBeforeExtend, (float) $rental->price);

        $averages = app(DashboardStats::class)->averageSpend($client);
        $this->assertEqualsWithDelta((float) $rental->price, $averages['total'], 0.01);

        $this->get(route('client.dashboard'))
            ->assertStatus(200)
            ->assertSee('PC-210 Komatsu')
            ->assertSee('data-chart', false);

        // Return active rental -> freed immediately
        $this->post(route('client.rentals.return', $rental))
            ->assertRedirect(route('client.rentals.show', $rental));

        $rental->refresh();
        $this->assertSame(RentalStatus::Returned, $rental->order_status);

        $this->get(route('catalog.index', ['from' => $from, 'until' => $extendedUntil]))
            ->assertStatus(200)
            ->assertSee('PC-210 Komatsu')
            ->assertSee('KX-057 Kubota');

        // 7. Full admin views client on dashboard, force-edits rental with reason, verifies audit log page
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $fullAdmin->email,
            'password' => 'password',
        ]);

        $this->get(route('admin.dashboard', ['q' => 'Cliente Jornada']))
            ->assertStatus(200)
            ->assertSee('Cliente Jornada');

        $this->put(route('admin.rentals.update', $rental), [
            'rental_date' => $from,
            'max_return_date' => $extendedUntil,
            'return_date' => today()->toDateString(),
            'price' => 1500.00,
            'order_status' => 'returned',
            'description' => 'Fecho verificado',
            'reason' => 'Acerto final aprovado em auditoria',
        ])->assertRedirect(route('admin.rentals.show', $rental));

        $this->get(route('admin.actions.index'))
            ->assertStatus(200)
            ->assertSee('Acerto final aprovado em auditoria');

        // 8. Read-only admin views dashboards & audit log (200), gets 403 on force-edit & inventory write
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $readOnlyAdmin->email,
            'password' => 'password',
        ]);

        $this->get(route('admin.dashboard'))->assertStatus(200);
        $this->get(route('admin.actions.index'))->assertStatus(200);
        $this->put(route('admin.rentals.update', $rental), [])->assertStatus(403);
        $this->post(route('admin.categories.store'), ['name' => 'Bloqueada'])->assertStatus(403);

        // 9. API smoke check: client gets Sanctum token, lists own rentals; admin token gets 403 on POST /api/v1/rentals
        $this->post(route('logout'));

        $clientToken = $this->postJson('/api/v1/auth/login', [
            'email' => $client->email,
            'password' => 'secret1234',
        ])->assertStatus(200)->json('token');

        $this->withToken($clientToken)
            ->getJson('/api/v1/rentals')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_record', $rental->id_record);

        app('auth')->forgetGuards();

        $adminLogin = $this->withoutToken()->postJson('/api/v1/auth/login', [
            'email' => $fullAdmin->email,
            'password' => 'password',
        ])->assertStatus(200)
            ->assertJsonPath('type', 'admin');

        $adminToken = $adminLogin->json('token');

        $this->withToken($adminToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('type', 'admin');

        $this->withToken($adminToken)
            ->postJson('/api/v1/rentals', [
                'pins' => [$unitA->pin],
                'from' => $from,
                'until' => $until,
            ])->assertStatus(403);

        $this->assertGreaterThanOrEqual(2, AdminActionHistory::count());
    }
}
