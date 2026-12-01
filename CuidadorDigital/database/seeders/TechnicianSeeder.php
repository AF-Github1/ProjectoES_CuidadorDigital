<?php

namespace Database\Seeders;

use App\Models\Technician;
use Illuminate\Database\Seeder;

class TechnicianSeeder extends Seeder
{
    public function run(): void
    {
        Technician::factory()->count(7)->create();
        Technician::factory()->unavailable()->count(1)->create();
    }
}
