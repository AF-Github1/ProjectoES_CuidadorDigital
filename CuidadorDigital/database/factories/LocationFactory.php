<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'latitude' => 37.7412000,
            'longitude' => -25.6756000,
            'location_name' => 'Em casa',
        ];
    }
}
