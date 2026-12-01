<?php

namespace Database\Factories;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalRecord>
 */
class RentalRecordFactory extends Factory
{
    protected $model = RentalRecord::class;

    public function definition(): array
    {
        $faker = fake('pt_PT');
        $start = now()->addDays($faker->numberBetween(3, 20))->startOfDay();
        $end = $start->copy()->addDays($faker->numberBetween(2, 10));

        return [
            'id_user' => Client::factory(),
            'id_location' => Location::factory()->worksite(),
            'order_status' => RentalStatus::Reserved->value,
            'rental_date' => $start->toDateString(),
            'return_date' => null,
            'max_return_date' => $end->toDateString(),
            'price' => $faker->randomFloat(2, 200, 3500),
            'description' => $faker->optional(0.6)->sentence(),
        ];
    }

    public function pendingPayment(): static
    {
        return $this->state(function () {
            $start = now()->addDays(fake()->numberBetween(3, 15))->startOfDay();
            $end = $start->copy()->addDays(fake()->numberBetween(2, 10));

            return [
                'order_status' => RentalStatus::PendingPayment->value,
                'rental_date' => $start->toDateString(),
                'return_date' => null,
                'max_return_date' => $end->toDateString(),
            ];
        });
    }

    public function reserved(): static
    {
        return $this->state(function () {
            $start = now()->addDays(fake()->numberBetween(3, 25))->startOfDay();
            $end = $start->copy()->addDays(fake()->numberBetween(2, 10));

            return [
                'order_status' => RentalStatus::Reserved->value,
                'rental_date' => $start->toDateString(),
                'return_date' => null,
                'max_return_date' => $end->toDateString(),
            ];
        });
    }

    public function active(): static
    {
        return $this->state(function () {
            $start = now()->subDays(fake()->numberBetween(1, 5))->startOfDay();
            $end = now()->addDays(fake()->numberBetween(2, 10))->startOfDay();

            return [
                'order_status' => RentalStatus::Active->value,
                'rental_date' => $start->toDateString(),
                'return_date' => null,
                'max_return_date' => $end->toDateString(),
            ];
        });
    }

    public function returned(): static
    {
        return $this->state(function () {
            $start = now()->subDays(fake()->numberBetween(20, 120))->startOfDay();
            $max = $start->copy()->addDays(fake()->numberBetween(3, 12));

            return [
                'order_status' => RentalStatus::Returned->value,
                'rental_date' => $start->toDateString(),
                'return_date' => $max->toDateString(),
                'max_return_date' => $max->toDateString(),
            ];
        });
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'order_status' => RentalStatus::Cancelled->value,
            'return_date' => null,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(function () {
            $start = now()->subDays(fake()->numberBetween(12, 25))->startOfDay();
            $max = now()->subDays(fake()->numberBetween(1, 5))->startOfDay();

            return [
                'order_status' => RentalStatus::Active->value,
                'rental_date' => $start->toDateString(),
                'return_date' => null,
                'max_return_date' => $max->toDateString(),
            ];
        });
    }

    public function withEquipment(int $count = 1): static
    {
        return $this->afterCreating(function (RentalRecord $rental) use ($count): void {
            $items = Equipment::factory()->count($count)->create();
            $items->load('specification');

            $rental->equipment()->attach($items->pluck('pin')->all());

            $dailySum = $items->sum(fn (Equipment $item): float => (float) ($item->specification?->time_price ?? 0));
            $rental->price = round($rental->days() * $dailySum, 2);
            $rental->save();
        });
    }
}
