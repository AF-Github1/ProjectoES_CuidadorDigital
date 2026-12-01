<?php

namespace Tests\Feature\Rental;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Payment;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function createPendingRentalFor(Client $client, ?Equipment $unit = null): RentalRecord
    {
        $unit ??= Equipment::factory()->create();

        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::PendingPayment,
            'rental_date' => now()->addDays(3)->toDateString(),
            'max_return_date' => now()->addDays(6)->toDateString(),
            'price' => 400.00,
        ]);
        $rental->equipment()->attach($unit->pin);

        return $rental;
    }

    public function test_payment_form_is_prefilled_and_displays_dummy_notice(): void
    {
        $client = Client::factory()->create(['name' => 'Maria Pacheco']);
        $rental = $this->createPendingRentalFor($client);

        $response = $this->actingAs($client, 'client')
            ->get(route('payment.create', $rental));

        $response->assertStatus(200);
        $response->assertSee('Pagamento simulado — os dados abaixo são fictícios e nenhum valor será cobrado.');
        $response->assertSee('Maria Pacheco');
        $response->assertSee('4242 4242 4242 4242');
        $response->assertSee(now()->addYears(2)->format('m/y'));
        $response->assertSee('123');
    }

    public function test_valid_payment_stores_only_last4_reserves_rental_and_renders_confirmation(): void
    {
        $client = Client::factory()->create(['name' => 'Maria Pacheco']);
        $rental = $this->createPendingRentalFor($client);

        $response = $this->actingAs($client, 'client')
            ->post(route('payment.store', $rental), [
                'card_holder' => 'Maria Pacheco',
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ]);

        $response->assertRedirect(route('payment.confirmation', $rental));

        $rental->refresh();
        $this->assertSame(RentalStatus::Reserved, $rental->order_status);

        $this->assertDatabaseHas('payment', [
            'id_record' => $rental->id_record,
            'card_holder' => 'Maria Pacheco',
            'card_last4' => '4242',
            'amount' => 400.00,
        ]);
        $this->assertDatabaseMissing('payment', [
            'card_last4' => '4242424242424242',
        ]);
        $this->assertDatabaseMissing('payment', [
            'card_last4' => '4242 4242 4242 4242',
        ]);

        $confirmation = $this->actingAs($client, 'client')
            ->get(route('payment.confirmation', $rental));
        $confirmation->assertStatus(200);
        $confirmation->assertSee('Pagamento simulado concluído!');
        $confirmation->assertSee('4242');
        $confirmation->assertSee('Reservado');
    }

    public function test_invalid_card_number_expiry_and_cvc_return_validation_errors(): void
    {
        $client = Client::factory()->create();
        $rental = $this->createPendingRentalFor($client);

        $response = $this->actingAs($client, 'client')
            ->from(route('payment.create', $rental))
            ->post(route('payment.store', $rental), [
                'card_holder' => '',
                'card_number' => '1234',
                'card_expiry' => '01/20',
                'card_cvc' => '12',
            ]);

        $response->assertRedirect(route('payment.create', $rental));
        $response->assertSessionHasErrors(['card_holder', 'card_number', 'card_expiry', 'card_cvc']);
        $this->assertSame(0, Payment::count());
    }

    public function test_paying_already_reserved_rental_fails(): void
    {
        $client = Client::factory()->create();
        $rental = $this->createPendingRentalFor($client);
        $rental->update(['order_status' => RentalStatus::Reserved]);

        $this->actingAs($client, 'client')
            ->get(route('payment.create', $rental))
            ->assertRedirect(route('client.rentals.show', $rental))
            ->assertSessionHas('error');

        $this->actingAs($client, 'client')
            ->post(route('payment.store', $rental), [
                'card_holder' => $client->name,
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ])
            ->assertRedirect(route('client.rentals.show', $rental))
            ->assertSessionHas('error');

        $this->assertSame(0, Payment::count());
    }

    public function test_paying_another_clients_rental_returns_403(): void
    {
        $owner = Client::factory()->create();
        $other = Client::factory()->create();
        $rental = $this->createPendingRentalFor($owner);

        $this->actingAs($other, 'client')
            ->get(route('payment.create', $rental))
            ->assertStatus(403);

        $this->actingAs($other, 'client')
            ->post(route('payment.store', $rental), [
                'card_holder' => $other->name,
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ])
            ->assertStatus(403);
    }

    public function test_payment_fails_if_another_rental_reserved_unit_in_the_meantime(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $unit = Equipment::factory()->create();

        $pendingA = $this->createPendingRentalFor($clientA, $unit);

        // Client B reserves the same unit for overlapping dates first
        $reservedB = RentalRecord::factory()->create([
            'id_user' => $clientB->id_user,
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->addDays(4)->toDateString(),
            'max_return_date' => now()->addDays(7)->toDateString(),
        ]);
        $reservedB->equipment()->attach($unit->pin);

        $response = $this->actingAs($clientA, 'client')
            ->from(route('payment.create', $pendingA))
            ->post(route('payment.store', $pendingA), [
                'card_holder' => $clientA->name,
                'card_number' => '4242 4242 4242 4242',
                'card_expiry' => now()->addYears(2)->format('m/y'),
                'card_cvc' => '123',
            ]);

        $response->assertRedirect(route('payment.create', $pendingA));
        $response->assertSessionHas('error');

        $pendingA->refresh();
        $this->assertSame(RentalStatus::PendingPayment, $pendingA->order_status);
        $this->assertSame(0, Payment::count());
    }
}
