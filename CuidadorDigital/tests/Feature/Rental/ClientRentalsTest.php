<?php

namespace Tests\Feature\Rental;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientRentalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_shows_only_own_rentals_filtered_by_tab(): void
    {
        $client = Client::factory()->create();
        $other = Client::factory()->create();

        $activeRental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Active,
        ]);
        $reservedRental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Reserved,
        ]);
        $pendingRental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::PendingPayment,
        ]);
        $returnedRental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Returned,
        ]);
        $otherRental = RentalRecord::factory()->create([
            'id_user' => $other->id_user,
            'order_status' => RentalStatus::Active,
        ]);

        $activeTab = $this->actingAs($client, 'client')
            ->get(route('client.rentals.index', ['tab' => 'active']));
        $activeTab->assertStatus(200);
        $activeTab->assertSee('#'.$activeRental->id_record);
        $activeTab->assertDontSee('#'.$reservedRental->id_record);
        $activeTab->assertDontSee('#'.$otherRental->id_record);

        $reservedTab = $this->actingAs($client, 'client')
            ->get(route('client.rentals.index', ['tab' => 'reserved']));
        $reservedTab->assertSee('#'.$reservedRental->id_record);
        $reservedTab->assertDontSee('#'.$activeRental->id_record);

        $pendingTab = $this->actingAs($client, 'client')
            ->get(route('client.rentals.index', ['tab' => 'pending']));
        $pendingTab->assertSee('#'.$pendingRental->id_record);
        $pendingTab->assertDontSee('#'.$returnedRental->id_record);

        $historyTab = $this->actingAs($client, 'client')
            ->get(route('client.rentals.index', ['tab' => 'history']));
        $historyTab->assertSee('#'.$returnedRental->id_record);
        $historyTab->assertDontSee('#'.$activeRental->id_record);
    }

    public function test_show_own_rental_succeeds_and_anothers_returns_403(): void
    {
        $owner = Client::factory()->create();
        $other = Client::factory()->create();
        $rental = RentalRecord::factory()->create(['id_user' => $owner->id_user]);

        $this->actingAs($owner, 'client')
            ->get(route('client.rentals.show', $rental))
            ->assertStatus(200)
            ->assertSee('Aluguer #'.$rental->id_record);

        $this->actingAs($other, 'client')
            ->get(route('client.rentals.show', $rental))
            ->assertStatus(403);
    }

    public function test_cancel_pending_or_reserved_rental_frees_availability(): void
    {
        $client = Client::factory()->create();
        $unit = Equipment::factory()->create();

        $from = now()->addDays(5)->startOfDay();
        $until = now()->addDays(9)->startOfDay();

        $reserved = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Reserved,
            'rental_date' => $from->toDateString(),
            'max_return_date' => $until->toDateString(),
        ]);
        $reserved->equipment()->attach($unit->pin);

        $availability = app(AvailabilityService::class);
        $this->assertFalse($availability->isAvailable($unit, $from, $until));

        $this->actingAs($client, 'client')
            ->post(route('client.rentals.cancel', $reserved))
            ->assertRedirect(route('client.rentals.show', $reserved))
            ->assertSessionHas('success');

        $reserved->refresh();
        $this->assertSame(RentalStatus::Cancelled, $reserved->order_status);
        $this->assertTrue($availability->isAvailable($unit, $from, $until));
    }

    public function test_cancelling_returned_rental_shows_error(): void
    {
        $client = Client::factory()->create();
        $returned = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Returned,
        ]);

        $this->actingAs($client, 'client')
            ->post(route('client.rentals.cancel', $returned))
            ->assertRedirect(route('client.rentals.show', $returned))
            ->assertSessionHas('error');

        $returned->refresh();
        $this->assertSame(RentalStatus::Returned, $returned->order_status);
    }
}
