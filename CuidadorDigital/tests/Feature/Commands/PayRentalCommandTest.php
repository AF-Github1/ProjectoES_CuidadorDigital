<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\PayRentalCommand;
use App\Enums\RentalStatus;
use App\Exceptions\EquipmentUnavailable;
use App\Exceptions\InvalidRentalTransition;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Support\PaymentData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayRentalCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_pay_creates_payment_and_transitions_to_reserved(): void
    {
        $equipment = Equipment::factory()->create();
        $rental = RentalRecord::factory()->pendingPayment()->create(['price' => 420.00]);
        $rental->equipment()->attach([$equipment->pin]);

        $payment = app(CommandInvoker::class)->run(
            new PayRentalCommand($rental, new PaymentData('Ana Costa', '4242 4242 4242 1234', '11/28', '999'))
        );

        $this->assertSame('1234', $payment->card_last4);
        $this->assertSame(420.00, (float) $payment->amount);
        $this->assertSame(RentalStatus::Reserved, $rental->fresh()->order_status);
    }

    public function test_pay_fails_if_overlapping_rental_was_paid_first(): void
    {
        $equipment = Equipment::factory()->create();

        $first = RentalRecord::factory()->reserved()->create([
            'rental_date' => now()->addDays(5)->toDateString(),
            'max_return_date' => now()->addDays(10)->toDateString(),
        ]);
        $first->equipment()->attach([$equipment->pin]);

        $second = RentalRecord::factory()->pendingPayment()->create([
            'rental_date' => now()->addDays(7)->toDateString(),
            'max_return_date' => now()->addDays(12)->toDateString(),
        ]);
        $second->equipment()->attach([$equipment->pin]);

        $this->expectException(EquipmentUnavailable::class);

        app(CommandInvoker::class)->run(
            new PayRentalCommand($second, new PaymentData('Ana Costa', '4242 4242 4242 4242', '11/28', '123'))
        );
    }

    public function test_pay_on_already_reserved_rental_throws_invalid_transition(): void
    {
        $rental = RentalRecord::factory()->reserved()->create();

        $this->expectException(InvalidRentalTransition::class);

        app(CommandInvoker::class)->run(
            new PayRentalCommand($rental, new PaymentData('Ana Costa', '4242 4242 4242 4242', '11/28', '123'))
        );
    }
}
