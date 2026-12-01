<?php

namespace Tests\Feature\Rental;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_cart_redirects_to_cart_with_error(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client, 'client')
            ->get(route('checkout.create'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->actingAs($client, 'client')
            ->post(route('checkout.store'), [
                'from' => now()->addDays(2)->toDateString(),
                'until' => now()->addDays(4)->toDateString(),
            ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
    }

    public function test_checkout_page_lists_cart_items_and_quote_preview_shows_total(): void
    {
        $client = Client::factory()->create();
        $warehouse = Location::factory()->warehouse()->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756,
        ]);
        $spec = Specification::factory()->create([
            'name' => 'Escavadora E50',
            'brand' => 'Bobcat',
            'time_price' => 100.00,
        ]);
        $unit = Equipment::factory()->create([
            'cat_code' => $spec->cat_code,
            'id_location' => $warehouse->id_location,
        ]);

        $this->actingAs($client, 'client')->post(route('cart.add', $unit));

        // 7 days at 100/day = 700, 10% discount = 70 -> 630.00 € (pickup)
        $response = $this->actingAs($client, 'client')->get(route('checkout.create', [
            'from' => now()->addDays(2)->toDateString(),
            'until' => now()->addDays(8)->toDateString(),
            'destination_mode' => 'pickup',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Escavadora E50 Bobcat');
        $response->assertSee('7 dias');
        $response->assertSee('630,00 €');
    }

    public function test_store_creates_pending_payment_rental_with_new_worksite_clears_cart_and_redirects_to_payment(): void
    {
        $client = Client::factory()->create();
        $warehouse = Location::factory()->warehouse()->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756,
        ]);
        $specA = Specification::factory()->create(['time_price' => 100.00]);
        $specB = Specification::factory()->create(['time_price' => 50.00]);
        $unitA = Equipment::factory()->create(['cat_code' => $specA->cat_code, 'id_location' => $warehouse->id_location]);
        $unitB = Equipment::factory()->create(['cat_code' => $specB->cat_code, 'id_location' => $warehouse->id_location]);

        $this->actingAs($client, 'client')->post(route('cart.add', $unitA));
        $this->actingAs($client, 'client')->post(route('cart.add', $unitB));

        $from = now()->addDays(3)->toDateString();
        $until = now()->addDays(5)->toDateString();

        $response = $this->actingAs($client, 'client')->post(route('checkout.store'), [
            'from' => $from,
            'until' => $until,
            'destination_mode' => 'new',
            'worksite_name' => 'Obra Ribeira Grande',
            'address' => 'Rua da Matriz 14',
            'postal_code' => '9600-516',
            'municipality' => 'Ribeira Grande',
            'description' => 'Entregar pela manhã',
        ]);

        $rental = RentalRecord::query()->latest('id_record')->first();
        $this->assertNotNull($rental);
        $response->assertRedirect(route('payment.create', $rental));

        $this->assertSame(RentalStatus::PendingPayment, $rental->order_status);
        $this->assertEqualsCanonicalizing([$unitA->pin, $unitB->pin], $rental->equipment()->pluck('equipment.pin')->all());
        $this->assertNotNull($rental->id_location);
        $this->assertGreaterThan(450.00, (float) $rental->price); // 3 days * 150 + delivery

        // Worksite saved with Ribeira Grande coordinates
        $worksite = Location::find($rental->id_location);
        $this->assertNotNull($worksite);
        $this->assertSame('worksite', $worksite->type);
        $this->assertSame($client->id_user, $worksite->id_user);
        $this->assertEqualsWithDelta(37.8210, (float) $worksite->latitude, 0.0001);
        $this->assertEqualsWithDelta(-25.5214, (float) $worksite->longitude, 0.0001);

        // Cart cleared
        $this->assertEmpty(session('cart', []));
    }

    public function test_another_clients_worksite_fails_validation(): void
    {
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $otherWorksite = Location::factory()->worksite($otherClient)->create();
        $unit = Equipment::factory()->create();

        $this->actingAs($client, 'client')->post(route('cart.add', $unit));

        $response = $this->actingAs($client, 'client')
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'from' => now()->addDays(2)->toDateString(),
                'until' => now()->addDays(4)->toDateString(),
                'destination_mode' => 'existing',
                'id_location' => $otherWorksite->id_location,
            ]);

        $response->assertRedirect(route('checkout.create'));
        $response->assertSessionHasErrors('id_location');
    }

    public function test_unavailable_unit_returns_with_error_flash(): void
    {
        $client = Client::factory()->create();
        $unit = Equipment::factory()->create();

        $blocking = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->addDays(4)->toDateString(),
            'max_return_date' => now()->addDays(8)->toDateString(),
        ]);
        $blocking->equipment()->attach($unit->pin);

        $this->actingAs($client, 'client')->post(route('cart.add', $unit));

        $response = $this->actingAs($client, 'client')
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'from' => now()->addDays(5)->toDateString(),
                'until' => now()->addDays(7)->toDateString(),
                'destination_mode' => 'pickup',
            ]);

        $response->assertRedirect(route('checkout.create'));
        $response->assertSessionHas('error');
        $this->assertSame(1, RentalRecord::count());
    }
}
