<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Technician;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = [
            [
                'name' => 'Armazém Central Ponta Delgada',
                'address' => 'Parque Industrial de Ponta Delgada, Lote 14, São Miguel',
                'type' => 'warehouse',
                'postal_code' => '9500-765',
                'latitude' => 37.7481200,
                'longitude' => -25.6624500,
                'id_technician' => null,
                'id_user' => null,
            ],
            [
                'name' => 'Armazém Ribeira Grande',
                'address' => 'Zona Industrial da Ribeira Grande, Lote 7, São Miguel',
                'type' => 'warehouse',
                'postal_code' => '9600-516',
                'latitude' => 37.8192400,
                'longitude' => -25.5218300,
                'id_technician' => null,
                'id_user' => null,
            ],
            [
                'name' => 'Armazém Lagoa',
                'address' => 'Rua dos Bombeiros Voluntários, 42, Lagoa, São Miguel',
                'type' => 'warehouse',
                'postal_code' => '9560-045',
                'latitude' => 37.7438900,
                'longitude' => -25.5731200,
                'id_technician' => null,
                'id_user' => null,
            ],
            [
                'name' => 'Armazém Angra do Heroísmo',
                'address' => 'Parque Industrial de Angra do Heroísmo, Lote 9, Terceira',
                'type' => 'warehouse',
                'postal_code' => '9700-135',
                'latitude' => 38.6615800,
                'longitude' => -27.2189400,
                'id_technician' => null,
                'id_user' => null,
            ],
        ];

        foreach ($warehouses as $warehouse) {
            Location::create($warehouse);
        }

        foreach (Technician::all() as $technician) {
            Location::factory()->technicianBase($technician)->create();
        }
    }
}
