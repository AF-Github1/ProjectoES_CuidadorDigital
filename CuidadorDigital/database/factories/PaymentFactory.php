<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\RentalRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $faker = fake('pt_PT');

        return [
            'id_record' => RentalRecord::factory(),
            'id_order' => null,
            'amount' => $faker->randomFloat(2, 120, 4000),
            'method' => 'card',
            'card_holder' => $faker->name(),
            'card_last4' => '4242',
            'paid_at' => now(),
        ];
    }
}
