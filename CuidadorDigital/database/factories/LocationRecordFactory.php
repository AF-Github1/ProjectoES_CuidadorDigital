<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\LocationRecord;
use App\Models\Nucleus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocationRecord>
 */
class LocationRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'patient_id' => User::factory()->patient(),
            'nucleus_id' => Nucleus::factory(),
            'recorded_at' => now(),
        ];
    }
}
