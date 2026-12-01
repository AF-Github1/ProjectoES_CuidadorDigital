<?php

namespace Tests\Feature\Builders;

use App\Builders\EquipmentSearchBuilder;
use App\Enums\RentalStatus;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Models\StatusRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentSearchBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_alone_combined_sorting_and_availability(): void
    {
        $catExcavators = Category::factory()->create(['name' => 'Escavadoras']);
        $catGenerators = Category::factory()->create(['name' => 'Geradores']);

        $locPDL = Location::factory()->warehouse()->create(['name' => 'Armazém PDL']);
        $locAngra = Location::factory()->warehouse()->create(['name' => 'Armazém Angra']);

        $specCheap = Specification::factory()->create([
            'name' => 'Alpha-100',
            'brand' => 'Komatsu',
            'time_price' => 120.00,
            'description' => 'Especificação económica',
        ]);
        $specMid = Specification::factory()->create([
            'name' => 'Beta-200',
            'brand' => 'Caterpillar',
            'time_price' => 300.00,
            'description' => 'Especificação intermédia',
        ]);
        $specExpensive = Specification::factory()->create([
            'name' => 'Gamma-300',
            'brand' => 'Volvo',
            'time_price' => 600.00,
            'description' => 'Especificação pesada',
        ]);

        $unitFree = Equipment::factory()->create([
            'pin' => 11111111,
            'cat_code' => $specCheap->cat_code,
            'id_category' => $catExcavators->id_category,
            'id_location' => $locPDL->id_location,
            'description' => null,
        ]);

        $unitReserved = Equipment::factory()->create([
            'pin' => 22222222,
            'cat_code' => $specMid->cat_code,
            'id_category' => $catExcavators->id_category,
            'id_location' => $locPDL->id_location,
            'description' => null,
        ]);

        $unitMaintenance = Equipment::factory()->create([
            'pin' => 33333333,
            'cat_code' => $specExpensive->cat_code,
            'id_category' => $catGenerators->id_category,
            'id_location' => $locAngra->id_location,
            'description' => null,
        ]);

        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved->value,
            'rental_date' => '2026-09-10',
            'max_return_date' => '2026-09-15',
        ]);
        $rental->equipment()->attach([$unitReserved->pin]);

        StatusRecord::factory()->create([
            'pin' => $unitMaintenance->pin,
            'start_date' => '2026-09-01 08:00:00',
            'end_date' => null,
        ]);

        // Search by brand / pin
        $byBrand = EquipmentSearchBuilder::new()->search('Komatsu')->get();
        $this->assertSame([$unitFree->pin], $byBrand->pluck('pin')->all());

        $byPin = EquipmentSearchBuilder::new()->search('22222222')->get();
        $this->assertSame([$unitReserved->pin], $byPin->pluck('pin')->all());

        // Filter by category
        $byCat = EquipmentSearchBuilder::new()->inCategory($catGenerators->id_category)->get();
        $this->assertSame([$unitMaintenance->pin], $byCat->pluck('pin')->all());

        // Filter by location
        $byLoc = EquipmentSearchBuilder::new()->atLocation($locPDL->id_location)->get();
        $this->assertCount(2, $byLoc);

        // AvailableBetween excludes reserved and maintenance units
        $available = EquipmentSearchBuilder::new()
            ->availableBetween('2026-09-12', '2026-09-14')
            ->get();
        $this->assertSame([$unitFree->pin], $available->pluck('pin')->all());

        // Sorting + combined filters + null no-ops + pagination
        $sortedDesc = EquipmentSearchBuilder::new()
            ->search(null)
            ->inCategory(null)
            ->atLocation(null)
            ->availableBetween(null, null)
            ->sortBy('price_desc')
            ->paginate(12);

        $this->assertSame(
            [$unitMaintenance->pin, $unitReserved->pin, $unitFree->pin],
            collect($sortedDesc->items())->pluck('pin')->all()
        );
        $this->assertTrue($sortedDesc->items()[0]->relationLoaded('specification'));
    }
}
