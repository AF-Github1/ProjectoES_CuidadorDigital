<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            TechnicianSeeder::class,
            CategorySeeder::class,
            LocationSeeder::class,
            SpecificationSeeder::class,
            EquipmentSeeder::class,
            ClientSeeder::class,
            AdminSeeder::class,
            RentalRecordSeeder::class,
            EquipmentOrderSeeder::class,
            StatusRecordSeeder::class,
            OrderSeeder::class,
            AdminActionHistorySeeder::class,
        ]);
    }
}
