<?php

namespace Tests\Feature\Rental;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Location;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_support_order_with_price_zero_and_nearest_available_technicians(): void
    {
        $client = Client::factory()->create();
        $worksite = Location::factory()->worksite($client)->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756, // Ponta Delgada
        ]);

        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'id_location' => $worksite->id_location,
            'order_status' => RentalStatus::Active,
        ]);

        // Nearest available technician (Ponta Delgada)
        $nearTech = Technician::factory()->create(['name' => 'Técnico Próximo', 'status' => 1]);
        Location::factory()->technicianBase($nearTech)->create([
            'latitude' => 37.7450,
            'longitude' => -25.6700,
        ]);

        // Mid-distance available technician (Ribeira Grande)
        $midTech = Technician::factory()->create(['name' => 'Técnico Intermédio', 'status' => 1]);
        Location::factory()->technicianBase($midTech)->create([
            'latitude' => 37.8210,
            'longitude' => -25.5214,
        ]);

        // Far available technician (Angra do Heroísmo)
        $farTech = Technician::factory()->create(['name' => 'Técnico Distante', 'status' => 1]);
        Location::factory()->technicianBase($farTech)->create([
            'latitude' => 38.6550,
            'longitude' => -27.2167,
        ]);

        // Unavailable technician right next door (must NOT be assigned)
        $busyTech = Technician::factory()->unavailable()->create(['name' => 'Técnico Indisponível']);
        Location::factory()->technicianBase($busyTech)->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756,
        ]);

        $this->actingAs($client, 'client')
            ->get(route('client.rentals.support.create', $rental))
            ->assertStatus(200)
            ->assertSee('O custo da assistência está incluído no contrato.');

        $response = $this->actingAs($client, 'client')
            ->post(route('client.rentals.support.store', $rental), [
                'support_type' => 'avaria',
                'description' => 'Fuga de óleo hidráulico no braço principal da escavadora.',
                'technicians_requested' => 2,
            ]);

        $response->assertRedirect(route('client.rentals.show', $rental));
        $response->assertSessionHas('success');

        $order = Order::where('id_record', $rental->id_record)->where('type', 'support')->first();
        $this->assertNotNull($order);
        $this->assertEqualsWithDelta(0.00, (float) $order->price, 0.01);
        $this->assertSame('approved', $order->status);
        $this->assertSame('avaria', $order->support_type);
        $this->assertSame($nearTech->id_technician, $order->technician);

        $attachedIds = $order->technicians()->pluck('technician.id_technician')->all();
        $this->assertEqualsCanonicalizing([$nearTech->id_technician, $midTech->id_technician], $attachedIds);
        $this->assertNotContains($busyTech->id_technician, $attachedIds);
        $this->assertNotContains($farTech->id_technician, $attachedIds);

        // Rental show page displays the support order with technician names and "Incluído"
        $show = $this->actingAs($client, 'client')->get(route('client.rentals.show', $rental));
        $show->assertSee('Técnico Próximo');
        $show->assertSee('Técnico Intermédio');
        $show->assertSee('Incluído');
    }

    public function test_with_no_available_technicians_order_is_pending_with_none_attached(): void
    {
        $client = Client::factory()->create();
        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Reserved,
        ]);

        Technician::factory()->unavailable()->create();

        $response = $this->actingAs($client, 'client')
            ->post(route('client.rentals.support.store', $rental), [
                'support_type' => 'manutencao',
                'description' => 'Necessitamos de afinação técnica antes de iniciar trabalhos.',
                'technicians_requested' => 1,
            ]);

        $response->assertRedirect(route('client.rentals.show', $rental));
        $response->assertSessionHas('success', 'Pedido registado; aguarda atribuição de técnico.');

        $order = Order::where('id_record', $rental->id_record)->where('type', 'support')->first();
        $this->assertNotNull($order);
        $this->assertSame('pending', $order->status);
        $this->assertNull($order->technician);
        $this->assertCount(0, $order->technicians);
    }

    public function test_validation_rejects_short_description_and_invalid_technician_count(): void
    {
        $client = Client::factory()->create();
        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Active,
        ]);

        $response = $this->actingAs($client, 'client')
            ->from(route('client.rentals.support.create', $rental))
            ->post(route('client.rentals.support.store', $rental), [
                'support_type' => 'avaria',
                'description' => 'Curto',
                'technicians_requested' => 5,
            ]);

        $response->assertRedirect(route('client.rentals.support.create', $rental));
        $response->assertSessionHasErrors(['description', 'technicians_requested']);
        $this->assertSame(0, Order::count());
    }

    public function test_another_client_gets_403_on_support_routes(): void
    {
        $owner = Client::factory()->create();
        $other = Client::factory()->create();
        $rental = RentalRecord::factory()->create([
            'id_user' => $owner->id_user,
            'order_status' => RentalStatus::Active,
        ]);

        $this->actingAs($other, 'client')
            ->get(route('client.rentals.support.create', $rental))
            ->assertStatus(403);

        $this->actingAs($other, 'client')
            ->post(route('client.rentals.support.store', $rental), [
                'support_type' => 'avaria',
                'description' => 'Problema grave no motor do equipamento.',
                'technicians_requested' => 1,
            ])
            ->assertStatus(403);
    }
}
