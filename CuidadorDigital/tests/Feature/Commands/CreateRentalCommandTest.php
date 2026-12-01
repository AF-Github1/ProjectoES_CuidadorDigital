<?php

namespace Tests\Feature\Commands;

use App\Builders\RentalBuilder;
use App\Commands\CommandInvoker;
use App\Commands\CreateRentalCommand;
use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateRentalCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_pending_rental_and_attaches_equipment(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->count(2)->create();

        $draft = RentalBuilder::new()
            ->forClient($client)
            ->withEquipment($equipment)
            ->from(now()->addDays(2))
            ->until(now()->addDays(4))
            ->withDescription('Teste criação')
            ->build();

        $rental = app(CommandInvoker::class)->run(new CreateRentalCommand($draft));

        $this->assertSame(RentalStatus::PendingPayment, $rental->order_status);
        $this->assertEquals($draft->quote->total, (float) $rental->price);
        $this->assertCount(2, $rental->equipment);
        $this->assertDatabaseCount('equipment_order', 2);
    }
}
