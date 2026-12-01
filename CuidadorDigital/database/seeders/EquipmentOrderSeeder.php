<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\RentalRecord;
use Illuminate\Database\Seeder;

class EquipmentOrderSeeder extends Seeder
{
    public function run(): void
    {
        $equipment = Equipment::all();
        if ($equipment->isEmpty()) {
            return;
        }

        // Safety pass: attach an equipment unit to any rental that doesn't already have one
        RentalRecord::doesntHave('equipment')->each(function (RentalRecord $rental) use ($equipment): void {
            $rental->equipment()->attach([$equipment->random()->pin]);
        });
    }
}
