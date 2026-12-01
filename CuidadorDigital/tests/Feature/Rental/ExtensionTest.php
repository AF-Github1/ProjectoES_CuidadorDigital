<?php

namespace Tests\Feature\Rental;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtensionTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveRental(Client $client, float $dailyPrice = 100.00): array
    {
        $spec = Specification::factory()->create([
            'name' => 'Escavadora X9',
            'brand' => 'Komatsu',
            'time_price' => $dailyPrice,
        ]);
        $unit = Equipment::factory()->create(['cat_code' => $spec->cat_code]);

        // 5-day active rental: day 0 to day 4 (5 inclusive days = 500€)
        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->toDateString(),
            'max_return_date' => now()->addDays(4)->toDateString(),
            'price' => 5 * $dailyPrice,
        ]);
        $rental->equipment()->attach($unit->pin);

        return [$rental, $unit];
    }

    public function test_quote_page_shows_delta_for_extra_days_and_dummy_payment_form(): void
    {
        $client = Client::factory()->create(['name' => 'Carlos Medeiros']);
        [$rental] = $this->createActiveRental($client, 100.00);

        // Extend by 3 extra days -> total 8 days -> 10% tier -> 3 * 100 * 0.90 = 270.00 €
        $newUntil = now()->addDays(7)->toDateString();

        $response = $this->actingAs($client, 'client')
            ->get(route('client.rentals.extend.create', [
                'rental' => $rental,
                'new_until' => $newUntil,
            ]));

        $response->assertStatus(200);
        $response->assertSee('+3 dias');
        $response->assertSee('270,00 €');
        $response->assertSee('Pagamento simulado — os dados abaixo são fictícios e nenhum valor será cobrado.');
        $response->assertSee('Carlos Medeiros');
        $response->assertSee('4242 4242 4242 4242');
    }

    public function test_successful_extension_updates_rental_creates_order_and_payment_and_blocks_catalog(): void
    {
        $client = Client::factory()->create(['name' => 'Carlos Medeiros']);
        [$rental, $unit] = $this->createActiveRental($client, 100.00);

        $newUntil = now()->addDays(7)->toDateString(); // +3 days -> 270.00 €

        $response = $this->actingAs($client, 'client')
            ->post(route('client.rentals.extend.store', $rental), [
                'new_until' => $newUntil,
                'card_holder' => 'Carlos Medeiros',
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ]);

        $response->assertRedirect(route('client.rentals.show', $rental));
        $response->assertSessionHas('success');

        $rental->refresh();
        $this->assertSame($newUntil, $rental->max_return_date->toDateString());
        $this->assertEqualsWithDelta(770.00, (float) $rental->price, 0.01);

        $order = Order::where('id_record', $rental->id_record)->where('type', 'extension')->first();
        $this->assertNotNull($order);
        $this->assertSame('approved', $order->status);
        $this->assertEqualsWithDelta(270.00, (float) $order->price, 0.01);
        $this->assertSame($newUntil, $order->requested_return_date?->toDateString());

        $this->assertDatabaseHas('payment', [
            'id_record' => $rental->id_record,
            'id_order' => $order->id,
            'amount' => 270.00,
            'card_last4' => '4242',
        ]);

        // Catalogue now shows the unit unavailable for the extended period
        $this->get(route('catalog.index', [
            'from' => now()->addDays(5)->toDateString(),
            'until' => $newUntil,
        ]))->assertDontSee('Escavadora X9 Komatsu');
    }

    public function test_extension_blocked_by_next_renter_shows_error_and_creates_nothing(): void
    {
        $client = Client::factory()->create();
        $nextClient = Client::factory()->create();
        [$rental, $unit] = $this->createActiveRental($client, 100.00);

        $conflictStart = now()->addDays(6);
        $nextRental = RentalRecord::factory()->create([
            'id_user' => $nextClient->id_user,
            'order_status' => RentalStatus::Reserved,
            'rental_date' => $conflictStart->toDateString(),
            'max_return_date' => now()->addDays(10)->toDateString(),
        ]);
        $nextRental->equipment()->attach($unit->pin);

        $response = $this->actingAs($client, 'client')
            ->from(route('client.rentals.extend.create', $rental))
            ->post(route('client.rentals.extend.store', $rental), [
                'new_until' => now()->addDays(8)->toDateString(),
                'card_holder' => $client->name,
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ]);

        $response->assertRedirect(route('client.rentals.extend.create', $rental));
        $response->assertSessionHas(
            'error',
            "Não é possível prolongar: o equipamento já está reservado a partir de {$conflictStart->format('d/m/Y')}."
        );

        $this->assertSame(0, Order::count());
        $this->assertSame(0, Payment::count());
    }

    public function test_date_not_after_current_max_fails_validation(): void
    {
        $client = Client::factory()->create();
        [$rental] = $this->createActiveRental($client);

        $response = $this->actingAs($client, 'client')
            ->from(route('client.rentals.extend.create', $rental))
            ->post(route('client.rentals.extend.store', $rental), [
                'new_until' => $rental->max_return_date->toDateString(),
                'card_holder' => $client->name,
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ]);

        $response->assertRedirect(route('client.rentals.extend.create', $rental));
        $response->assertSessionHasErrors('new_until');
    }

    public function test_returned_rental_cannot_be_extended(): void
    {
        $client = Client::factory()->create();
        [$rental] = $this->createActiveRental($client);
        $rental->update(['order_status' => RentalStatus::Returned, 'return_date' => now()->toDateString()]);

        $this->actingAs($client, 'client')
            ->get(route('client.rentals.extend.create', $rental))
            ->assertRedirect(route('client.rentals.show', $rental))
            ->assertSessionHas('error');

        $this->actingAs($client, 'client')
            ->post(route('client.rentals.extend.store', $rental), [
                'new_until' => now()->addDays(10)->toDateString(),
                'card_holder' => $client->name,
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ])
            ->assertRedirect(route('client.rentals.show', $rental))
            ->assertSessionHas('error');

        $this->assertSame(0, Order::count());
    }

    public function test_another_client_cannot_extend_rental(): void
    {
        $owner = Client::factory()->create();
        $other = Client::factory()->create();
        [$rental] = $this->createActiveRental($owner);

        $this->actingAs($other, 'client')
            ->get(route('client.rentals.extend.create', $rental))
            ->assertStatus(403);

        $this->actingAs($other, 'client')
            ->post(route('client.rentals.extend.store', $rental), [
                'new_until' => now()->addDays(10)->toDateString(),
                'card_holder' => $other->name,
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ])
            ->assertStatus(403);
    }
}
