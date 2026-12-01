<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\RequestSupportCommand;
use App\Models\Client;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestSupportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigns_nearest_available_technicians_at_zero_price(): void
    {
        $client = Client::factory()->create();
        $worksite = Location::factory()->worksite($client)->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756, // Ponta Delgada
        ]);
        $rental = RentalRecord::factory()->active()->create([
            'id_user' => $client->id_user,
            'id_location' => $worksite->id_location,
        ]);

        $farTech = Technician::factory()->create();
        Location::factory()->technicianBase($farTech)->create([
            'latitude' => 38.6550,
            'longitude' => -27.2167, // Angra (~170 km)
        ]);

        $nearTech = Technician::factory()->create();
        Location::factory()->technicianBase($nearTech)->create([
            'latitude' => 37.7450,
            'longitude' => -25.6700, // ~0.6 km
        ]);

        $midTech = Technician::factory()->create();
        Location::factory()->technicianBase($midTech)->create([
            'latitude' => 37.8210,
            'longitude' => -25.5214, // Ribeira Grande (~16 km)
        ]);

        $unavailableNearest = Technician::factory()->unavailable()->create();
        Location::factory()->technicianBase($unavailableNearest)->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756,
        ]);

        $order = app(CommandInvoker::class)->run(
            new RequestSupportCommand($rental, 'Avaria no motor', 2, 'avaria')
        );

        $this->assertSame('support', $order->type);
        $this->assertSame('avaria', $order->support_type);
        $this->assertSame('approved', $order->status);
        $this->assertSame(0.00, (float) $order->price);
        $this->assertSame(2, $order->technicians_requested);
        $this->assertEquals($nearTech->id_technician, $order->technician);
        $this->assertEqualsCanonicalizing(
            [$nearTech->id_technician, $midTech->id_technician],
            $order->technicians->pluck('id_technician')->all()
        );
    }

    public function test_stays_pending_when_no_technicians_are_available(): void
    {
        Technician::factory()->unavailable()->create();
        $rental = RentalRecord::factory()->active()->create();

        $order = app(CommandInvoker::class)->run(
            new RequestSupportCommand($rental, 'Sem técnicos livres', 1, 'manutencao')
        );

        $this->assertSame('pending', $order->status);
        $this->assertNull($order->technician);
        $this->assertCount(0, $order->technicians);
    }
}
