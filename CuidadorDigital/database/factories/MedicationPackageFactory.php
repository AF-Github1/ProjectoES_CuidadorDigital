<?php

namespace Database\Factories;

use App\Enums\MedicationPackageStatus;
use App\Models\Medication;
use App\Models\MedicationPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicationPackage>
 */
class MedicationPackageFactory extends Factory
{
    protected $model = MedicationPackage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'medication_id' => Medication::factory(),
            'label' => 'Caixa #1',
            'package_type' => 'caixa',
            'initial_quantity' => 20.00,
            'remaining_quantity' => 20.00,
            'status' => MedicationPackageStatus::Sealed,
            'expiry_date' => now()->addYear()->toDateString(),
            'opened_at' => null,
            'notes' => null,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (): array => [
            'status' => MedicationPackageStatus::Open,
            'opened_at' => now()->toDateString(),
        ]);
    }

    public function empty(): static
    {
        return $this->state(fn (): array => [
            'remaining_quantity' => 0.00,
            'status' => MedicationPackageStatus::Empty,
            'opened_at' => now()->subDays(10)->toDateString(),
        ]);
    }
}
