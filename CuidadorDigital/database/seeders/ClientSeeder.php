<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Location;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $demoClient = Client::factory()->create([
            'name' => 'João Mendes Construções',
            'email' => 'cliente@demo.pt',
            'phone' => '961234567',
            'address' => 'Avenida Infante Dom Henrique, 71, Ponta Delgada',
        ]);

        Location::factory()->worksite($demoClient)->count(3)->create();

        $otherClients = Client::factory()->count(19)->create();

        foreach ($otherClients as $client) {
            Location::factory()
                ->worksite($client)
                ->count(random_int(1, 3))
                ->create();
        }
    }
}
