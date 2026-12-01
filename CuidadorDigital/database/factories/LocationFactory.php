<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Location;
use App\Models\Technician;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        $faker = fake('pt_PT');
        $isSaoMiguel = $faker->boolean(75);

        if ($isSaoMiguel) {
            $lat = $faker->randomFloat(7, 37.7000000, 37.8500000);
            $lng = $faker->randomFloat(7, -25.8500000, -25.1500000);
            $city = $faker->randomElement(['Ponta Delgada', 'Ribeira Grande', 'Lagoa', 'Vila Franca do Campo']);
            $postalCode = $faker->numerify('9500-###');
        } else {
            $lat = $faker->randomFloat(7, 38.6500000, 38.8000000);
            $lng = $faker->randomFloat(7, -27.3500000, -27.0500000);
            $city = $faker->randomElement(['Angra do Heroísmo', 'Praia da Vitória']);
            $postalCode = $faker->numerify('9700-###');
        }

        return [
            'address' => $faker->streetAddress().', '.$city,
            'name' => 'Armazém '.$city,
            'type' => 'warehouse',
            'postal_code' => $postalCode,
            'latitude' => $lat,
            'longitude' => $lng,
            'id_technician' => null,
            'id_user' => null,
        ];
    }

    public function warehouse(): static
    {
        return $this->state(fn () => [
            'type' => 'warehouse',
            'id_technician' => null,
            'id_user' => null,
        ]);
    }

    public function worksite(?Client $client = null): static
    {
        return $this->state(fn () => [
            'name' => 'Obra '.fake('pt_PT')->city(),
            'type' => 'worksite',
            'id_technician' => null,
            'id_user' => $client?->id_user ?? Client::factory(),
        ]);
    }

    public function technicianBase(?Technician $technician = null): static
    {
        return $this->state(fn () => [
            'name' => 'Base Técnica '.fake('pt_PT')->city(),
            'type' => 'technician',
            'id_technician' => $technician?->id_technician ?? Technician::factory(),
            'id_user' => null,
        ]);
    }
}
