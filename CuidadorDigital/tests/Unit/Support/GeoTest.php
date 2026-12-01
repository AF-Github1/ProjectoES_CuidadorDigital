<?php

namespace Tests\Unit\Support;

use App\Support\Geo;
use PHPUnit\Framework\TestCase;

class GeoTest extends TestCase
{
    public function test_ponta_delgada_to_angra_distance_is_approximately_170_km(): void
    {
        $km = Geo::haversineKm(37.7412, -25.6756, 38.6550, -27.2167);

        $this->assertEqualsWithDelta(170.0, $km, 10.0);
    }

    public function test_same_coordinates_return_zero_distance(): void
    {
        $this->assertEqualsWithDelta(0.0, Geo::haversineKm(37.7412, -25.6756, 37.7412, -25.6756), 0.0001);
    }
}
