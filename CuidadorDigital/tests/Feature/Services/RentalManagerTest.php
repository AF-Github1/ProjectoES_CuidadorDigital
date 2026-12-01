<?php

namespace Tests\Feature\Services;

use App\Enums\RentalStatus;
use App\Facades\Rentals;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Specification;
use App\Models\Technician;
use App\Services\RentalManager;
use App\Support\PaymentData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_facade_resolves_to_singleton_rental_manager(): void
    {
        $first = Rentals::getFacadeRoot();
        $second = app(RentalManager::class);

        $this->assertInstanceOf(RentalManager::class, $first);
        $this->assertSame($first, $second);
    }

    public function test_full_rental_lifecycle_through_facade(): void
    {
        $client = Client::factory()->create();
        $admin = Admin::factory()->full()->create();
        $warehouse = Location::factory()->warehouse()->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756,
        ]);
        $worksite = Location::factory()->worksite($client)->create([
            'latitude' => 37.7450,
            'longitude' => -25.6700,
        ]);
        $spec = Specification::factory()->create(['time_price' => 100.00]);
        $equipment = Equipment::factory()->create([
            'cat_code' => $spec->cat_code,
            'id_location' => $warehouse->id_location,
        ]);

        $tech = Technician::factory()->create();
        Location::factory()->technicianBase($tech)->create([
            'latitude' => 37.7460,
            'longitude' => -25.6710,
        ]);

        $from = now()->addDays(2)->startOfDay();
        $until = now()->addDays(4)->startOfDay(); // 3 days -> 300 + 25 delivery = 325

        // 1. Quote
        $quote = Rentals::quote($client, [$equipment->pin], $from, $until, $worksite);
        $this->assertSame(325.00, $quote->total);

        // 2. Create
        $rental = Rentals::create($client, [$equipment->pin], $from, $until, $worksite, 'Obra central');
        $this->assertSame(RentalStatus::PendingPayment, $rental->order_status);
        $this->assertSame(325.00, (float) $rental->price);
        $this->assertTrue(Rentals::isAvailable($equipment, $from, $until)); // pending doesn't block

        // 3. Pay
        $paymentData = new PaymentData('João Silva', '4242 4242 4242 4242', '12/29', '123');
        $payment = Rentals::pay($rental, $paymentData);
        $rental->refresh();
        $this->assertSame(RentalStatus::Reserved, $rental->order_status);
        $this->assertSame('4242', $payment->card_last4);
        $this->assertSame(325.00, (float) $payment->amount);
        $this->assertFalse(Rentals::isAvailable($equipment, $from, $until));

        // 4. Deliver (by admin -> logged)
        $rental = Rentals::deliver($rental, $admin);
        $this->assertSame(RentalStatus::Active, $rental->order_status);
        $this->assertDatabaseCount('admin_action_history', 1);

        // 5. Extend (+2 days -> 5 total days -> 0% discount -> +200.00)
        $newUntil = $until->copy()->addDays(2);
        $extQuote = Rentals::quoteExtension($rental, $newUntil);
        $this->assertSame(200.00, $extQuote->total);

        $extOrder = Rentals::extend($rental, $newUntil, $paymentData);
        $rental->refresh();
        $this->assertSame('extension', $extOrder->type);
        $this->assertSame('approved', $extOrder->status);
        $this->assertSame(525.00, (float) $rental->price);
        $this->assertSame($newUntil->toDateString(), $rental->max_return_date->toDateString());
        $this->assertCount(2, $rental->payments);

        // 6. Request support (price = 0, nearest technician assigned)
        $supportOrder = Rentals::requestSupport($rental, 'Fuga hidráulica', 1, 'avaria');
        $this->assertSame('support', $supportOrder->type);
        $this->assertSame('approved', $supportOrder->status);
        $this->assertSame(0.00, (float) $supportOrder->price);
        $this->assertEquals($tech->id_technician, $supportOrder->technician);
        $this->assertCount(1, $supportOrder->technicians);

        // 7. Return (by client -> no new admin log)
        $returnDate = $newUntil->copy();
        $rental = Rentals::return($rental, $returnDate);
        $this->assertSame(RentalStatus::Returned, $rental->order_status);
        $this->assertSame($returnDate->toDateString(), $rental->return_date->toDateString());
        $this->assertTrue(Rentals::isAvailable($equipment, $from, $newUntil));
        $this->assertDatabaseCount('admin_action_history', 1);
    }

    public function test_create_and_cancel_through_facade(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create();

        $rental = Rentals::create($client, [$equipment->pin], now()->addDays(2), now()->addDays(5));
        $cancelled = Rentals::cancel($rental);

        $this->assertSame(RentalStatus::Cancelled, $cancelled->order_status);
        $this->assertDatabaseCount('admin_action_history', 0);
    }
}
