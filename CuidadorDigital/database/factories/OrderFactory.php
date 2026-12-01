<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Models\Technician;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $faker = fake('pt_PT');

        return [
            'user' => Client::factory(),
            'technician' => Technician::factory(),
            'price' => 0.00,
            'id_record' => RentalRecord::factory(),
            'type' => 'support',
            'support_type' => $faker->randomElement(['avaria', 'manutencao', 'operacao', 'outro']),
            'status' => $faker->randomElement(['pending', 'approved', 'completed']),
            'description' => 'Pedido de assistência técnica em obra.',
            'requested_return_date' => null,
            'technicians_requested' => $faker->numberBetween(1, 3),
        ];
    }

    public function support(): static
    {
        return $this->state(fn () => [
            'type' => 'support',
            'support_type' => fake('pt_PT')->randomElement(['avaria', 'manutencao', 'operacao', 'outro']),
            'price' => 0.00,
            'requested_return_date' => null,
        ]);
    }

    public function extension(): static
    {
        return $this->state(fn () => [
            'type' => 'extension',
            'support_type' => null,
            'technician' => null,
            'price' => fake('pt_PT')->randomFloat(2, 80, 1200),
            'description' => 'Pedido de extensão do prazo de aluguer.',
            'requested_return_date' => now()->addDays(fake()->numberBetween(10, 30))->toDateString(),
            'technicians_requested' => 1,
        ]);
    }
}
