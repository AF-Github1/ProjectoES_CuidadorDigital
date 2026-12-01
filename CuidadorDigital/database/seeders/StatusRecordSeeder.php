<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\StatusRecord;
use Illuminate\Database\Seeder;

class StatusRecordSeeder extends Seeder
{
    public function run(): void
    {
        $equipment = Equipment::inRandomOrder()->take(10)->get();

        foreach ($equipment as $index => $item) {
            if ($index < 4) {
                StatusRecord::factory()->open()->create(['pin' => $item->pin]);
            } else {
                StatusRecord::factory()->closed()->create(['pin' => $item->pin]);
            }
        }
    }
}
