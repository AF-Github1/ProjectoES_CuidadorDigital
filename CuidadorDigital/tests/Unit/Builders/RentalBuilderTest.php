<?php

namespace Tests\Unit\Builders;

use App\Builders\RentalBuilder;
use App\Enums\RentalStatus;
use App\Exceptions\EquipmentUnavailable;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class RentalBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_build_returns_draft_with_correct_quote(): void
    {
        $client = Client::factory()->create();
        $worksite = Location::factory()->worksite($client)->create([
            'latitude' => 37.7450,
            'longitude' => -25.6700,
        ]);
        $warehouse = Location::factory()->warehouse()->create([
            'latitude' => 37.7412,
            'longitude' => -25.6756,
        ]);
        $spec = Specification::factory()->create(['time_price' => 100.00]);
        $equipment = Equipment::factory()->create([
            'cat_code' => $spec->cat_code,
            'id_location' => $warehouse->id_location,
        ]);

        $from = now()->addDays(2)->startOfDay();
        $until = now()->addDays(4)->startOfDay(); // 3 inclusive days

        $draft = RentalBuilder::new()
            ->forClient($client)
            ->addEquipment($equipment)
            ->from($from)
            ->until($until)
            ->deliverTo($worksite)
            ->withDescription('Obra na avenida')
            ->build();

        $this->assertEquals($client->id_user, $draft->client->id_user);
        $this->assertCount(1, $draft->equipment);
        $this->assertSame(3, $draft->quote->days);
        $this->assertSame(300.00, $draft->quote->subtotal);
        $this->assertSame(25.00, $draft->quote->delivery);
        $this->assertSame(325.00, $draft->quote->total);
        $this->assertSame('Obra na avenida', $draft->description);
    }

    public function test_missing_equipment_throws_invalid_argument(): void
    {
        $client = Client::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        RentalBuilder::new()
            ->forClient($client)
            ->from(now()->addDay())
            ->until(now()->addDays(3))
            ->build();
    }

    public function test_past_from_date_throws_invalid_argument(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        RentalBuilder::new()
            ->forClient($client)
            ->addEquipment($equipment)
            ->from(now()->subDay())
            ->until(now()->addDays(2))
            ->build();
    }

    public function test_until_before_from_throws_invalid_argument(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        RentalBuilder::new()
            ->forClient($client)
            ->addEquipment($equipment)
            ->from(now()->addDays(5))
            ->until(now()->addDays(3))
            ->build();
    }

    public function test_another_clients_worksite_throws_invalid_argument(): void
    {
        $client = Client::factory()->create();
        $other = Client::factory()->create();
        $othersWorksite = Location::factory()->worksite($other)->create();
        $equipment = Equipment::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        RentalBuilder::new()
            ->forClient($client)
            ->addEquipment($equipment)
            ->from(now()->addDays(2))
            ->until(now()->addDays(4))
            ->deliverTo($othersWorksite)
            ->build();
    }

    public function test_unavailable_equipment_throws_equipment_unavailable(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create();

        $blocking = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved->value,
            'rental_date' => now()->addDays(3)->toDateString(),
            'max_return_date' => now()->addDays(7)->toDateString(),
        ]);
        $blocking->equipment()->attach([$equipment->pin]);

        try {
            RentalBuilder::new()
                ->forClient($client)
                ->addEquipment($equipment)
                ->from(now()->addDays(4))
                ->until(now()->addDays(6))
                ->build();

            $this->fail('Expected EquipmentUnavailable exception was not thrown.');
        } catch (EquipmentUnavailable $e) {
            $this->assertSame([$equipment->pin], $e->pins());
        }
    }
}
