<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\ExtendRentalCommand;
use App\Enums\RentalStatus;
use App\Exceptions\EquipmentUnavailable;
use App\Exceptions\InvalidRentalTransition;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Support\PaymentData;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtendRentalCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_extends_active_rental_creates_order_and_payment_and_updates_price(): void
    {
        $spec = Specification::factory()->create(['time_price' => 100.00]);
        $equipment = Equipment::factory()->create(['cat_code' => $spec->cat_code]);

        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active->value,
            'rental_date' => '2026-06-01',
            'max_return_date' => '2026-06-05', // 5 days
            'price' => 500.00,
        ]);
        $rental->equipment()->attach([$equipment->pin]);

        // +3 days -> new total 8 days (10% tier) -> delta = 3 * 100 * 0.90 = 270.00
        $order = app(CommandInvoker::class)->run(
            new ExtendRentalCommand(
                $rental,
                Carbon::parse('2026-06-08'),
                new PaymentData('Pedro Lopes', '4242 4242 4242 4242', '12/29', '123')
            )
        );

        $rental->refresh();

        $this->assertSame('extension', $order->type);
        $this->assertSame('approved', $order->status);
        $this->assertSame(270.00, (float) $order->price);
        $this->assertSame('2026-06-08', $order->requested_return_date->toDateString());
        $this->assertSame('2026-06-08', $rental->max_return_date->toDateString());
        $this->assertSame(770.00, (float) $rental->price);
        $this->assertDatabaseHas('payment', [
            'id_record' => $rental->id_record,
            'id_order' => $order->id,
            'amount' => 270.00,
        ]);
    }

    public function test_extend_fails_when_next_renter_blocks_extra_period(): void
    {
        $equipment = Equipment::factory()->create();

        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active->value,
            'rental_date' => '2026-06-01',
            'max_return_date' => '2026-06-05',
        ]);
        $rental->equipment()->attach([$equipment->pin]);

        $nextRenter = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved->value,
            'rental_date' => '2026-06-07',
            'max_return_date' => '2026-06-10',
        ]);
        $nextRenter->equipment()->attach([$equipment->pin]);

        try {
            app(CommandInvoker::class)->run(
                new ExtendRentalCommand(
                    $rental,
                    Carbon::parse('2026-06-08'),
                    new PaymentData('Pedro Lopes', '4242 4242 4242 4242', '12/29', '123')
                )
            );
            $this->fail('Expected EquipmentUnavailable exception was not thrown.');
        } catch (EquipmentUnavailable $e) {
            $this->assertSame([$equipment->pin], $e->pins());
        }

        $this->assertDatabaseCount('order', 0);
        $this->assertDatabaseCount('payment', 0);
    }

    public function test_extend_on_returned_rental_throws_invalid_transition(): void
    {
        $rental = RentalRecord::factory()->returned()->create();

        $this->expectException(InvalidRentalTransition::class);

        app(CommandInvoker::class)->run(
            new ExtendRentalCommand(
                $rental,
                $rental->max_return_date->copy()->addDays(3),
                new PaymentData('Pedro Lopes', '4242 4242 4242 4242', '12/29', '123')
            )
        );
    }
}
