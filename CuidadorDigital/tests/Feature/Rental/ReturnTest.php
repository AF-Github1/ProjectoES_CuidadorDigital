<?php

namespace Tests\Feature\Rental;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_returns_active_rental_and_unit_becomes_available_immediately(): void
    {
        $client = Client::factory()->create();
        $spec = Specification::factory()->create(['name' => 'Betoneira B200', 'brand' => 'Altrad']);
        $unit = Equipment::factory()->create(['cat_code' => $spec->cat_code]);

        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(2)->toDateString(),
            'max_return_date' => now()->addDays(5)->toDateString(),
            'return_date' => null,
        ]);
        $rental->equipment()->attach($unit->pin);

        $availability = app(AvailabilityService::class);
        $remainingFrom = now()->addDay()->startOfDay();
        $remainingUntil = now()->addDays(4)->startOfDay();

        $this->assertFalse($availability->isAvailable($unit, $remainingFrom, $remainingUntil));

        $response = $this->actingAs($client, 'client')
            ->post(route('client.rentals.return', $rental));

        $response->assertRedirect(route('client.rentals.show', $rental));
        $response->assertSessionHas('success', 'Devolução registada. Obrigado!');

        $rental->refresh();
        $this->assertSame(RentalStatus::Returned, $rental->order_status);
        $this->assertSame(today()->toDateString(), $rental->return_date?->toDateString());

        // Available again right away for remaining days of the original period
        $this->assertTrue($availability->isAvailable($unit, $remainingFrom, $remainingUntil));

        $this->get(route('catalog.index', [
            'from' => $remainingFrom->toDateString(),
            'until' => $remainingUntil->toDateString(),
        ]))->assertSee('Betoneira B200 Altrad');
    }

    public function test_returning_reserved_rental_shows_error(): void
    {
        $client = Client::factory()->create();
        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Reserved,
        ]);

        $this->actingAs($client, 'client')
            ->post(route('client.rentals.return', $rental))
            ->assertRedirect(route('client.rentals.show', $rental))
            ->assertSessionHas('error');

        $rental->refresh();
        $this->assertSame(RentalStatus::Reserved, $rental->order_status);
    }

    public function test_another_client_gets_403_when_returning_rental(): void
    {
        $owner = Client::factory()->create();
        $other = Client::factory()->create();
        $rental = RentalRecord::factory()->create([
            'id_user' => $owner->id_user,
            'order_status' => RentalStatus::Active,
        ]);

        $this->actingAs($other, 'client')
            ->post(route('client.rentals.return', $rental))
            ->assertStatus(403);
    }

    public function test_admin_gets_403_on_client_return_route(): void
    {
        $admin = Admin::factory()->full()->create();
        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('client.rentals.return', $rental))
            ->assertStatus(403);
    }
}
