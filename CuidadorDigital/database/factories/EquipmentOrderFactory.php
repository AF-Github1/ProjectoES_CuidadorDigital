<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\EquipmentOrder;
use App\Models\RentalRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentOrder>
 */
class EquipmentOrderFactory extends Factory
{
    protected $model = EquipmentOrder::class;

    public function definition(): array
    {
        return [
            'pin' => Equipment::factory(),
            'id_record' => RentalRecord::factory(),
        ];
    }
}
