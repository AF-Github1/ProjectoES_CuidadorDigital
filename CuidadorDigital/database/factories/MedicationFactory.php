<?php

namespace Database\Factories;

use App\Enums\MedicationStatus;
use App\Models\Medication;
use App\Models\Nucleus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medication>
 */
class MedicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'name' => fake()->randomElement(['Ben-u-ron 1000 mg', 'Omeprazol 20 mg', 'Brufen 400 mg', 'Metformina 500 mg']),
            'dosage_quantity' => 1.00,
            'unit_type' => 'comprimidos',
            'total_quantity' => 24.00,
            'min_quantity' => 5.00,
            'status' => MedicationStatus::Normal,
            'expiry_date' => now()->addYear()->toDateString(),
            'added_date' => now()->toDateString(),
            'opened_at' => now()->subMonth()->toDateString(),
            'description' => 'Tomar com um copo de água.',
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn () => [
            'total_quantity' => 4.00,
            'min_quantity' => 5.00,
            'status' => MedicationStatus::LowStock,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => [
            'total_quantity' => 0.00,
            'min_quantity' => 5.00,
            'status' => MedicationStatus::OutOfStock,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expiry_date' => now()->subDays(5)->toDateString(),
            'status' => MedicationStatus::Expired,
        ]);
    }
}
