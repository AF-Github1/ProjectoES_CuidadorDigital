<?php

namespace Tests\Feature\Catalog;

use App\Enums\RentalStatus;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Models\StatusRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_equipment_with_details(): void
    {
        $category = Category::factory()->create(['name' => 'Escavadoras']);
        $warehouse = Location::factory()->warehouse()->create(['name' => 'Armazém Ponta Delgada']);
        $spec = Specification::factory()->create([
            'name' => 'PC-210',
            'brand' => 'Komatsu',
            'time_price' => 320.00,
        ]);
        $equipment = Equipment::factory()->create([
            'cat_code' => $spec->cat_code,
            'id_category' => $category->id_category,
            'id_location' => $warehouse->id_location,
        ]);

        $response = $this->get(route('catalog.index'));

        $response->assertStatus(200);
        $response->assertSee('PC-210 Komatsu');
        $response->assertSee('Escavadoras');
        $response->assertSee('Armazém Ponta Delgada');
        $response->assertSee('320,00 €');
        $response->assertSee((string) $equipment->pin);
        $response->assertSee('1 equipamento');
    }

    public function test_keyword_search_matches_brand_and_name(): void
    {
        $specMatchBrand = Specification::factory()->create(['name' => 'ZX-130', 'brand' => 'Hitachi', 'description' => 'Escavadora de rastos']);
        $specMatchName = Specification::factory()->create(['name' => 'Gerador Industrial', 'brand' => 'Himoinsa', 'description' => 'Grupo eletrogéneo']);
        $specOther = Specification::factory()->create(['name' => 'Compactador R10', 'brand' => 'Wacker', 'description' => 'Placa vibratória']);

        Equipment::factory()->create(['cat_code' => $specMatchBrand->cat_code, 'description' => null]);
        Equipment::factory()->create(['cat_code' => $specMatchName->cat_code, 'description' => null]);
        Equipment::factory()->create(['cat_code' => $specOther->cat_code, 'description' => null]);

        $byBrand = $this->get(route('catalog.index', ['q' => 'Hitachi']));
        $byBrand->assertStatus(200);
        $byBrand->assertSee('ZX-130 Hitachi');
        $byBrand->assertDontSee('Gerador Industrial Himoinsa');
        $byBrand->assertDontSee('Compactador R10 Wacker');

        $byName = $this->get(route('catalog.index', ['q' => 'Gerador']));
        $byName->assertStatus(200);
        $byName->assertSee('Gerador Industrial Himoinsa');
        $byName->assertDontSee('ZX-130 Hitachi');
    }

    public function test_category_filter_and_pretty_category_route(): void
    {
        $catA = Category::factory()->create(['name' => 'Gruas']);
        $catB = Category::factory()->create(['name' => 'Betoneiras']);

        $specA = Specification::factory()->create(['name' => 'Torre T50', 'brand' => 'Liebherr']);
        $specB = Specification::factory()->create(['name' => 'Mix 300', 'brand' => 'Altrad']);

        Equipment::factory()->create(['cat_code' => $specA->cat_code, 'id_category' => $catA->id_category]);
        Equipment::factory()->create(['cat_code' => $specB->cat_code, 'id_category' => $catB->id_category]);

        $response = $this->get(route('catalog.index', ['category' => $catA->id_category]));
        $response->assertStatus(200);
        $response->assertSee('Torre T50 Liebherr');
        $response->assertDontSee('Mix 300 Altrad');

        $pretty = $this->get(route('catalog.category', $catB));
        $pretty->assertStatus(200);
        $pretty->assertSee('Mix 300 Altrad');
        $pretty->assertDontSee('Torre T50 Liebherr');
    }

    public function test_location_filter_limits_results_to_selected_warehouse(): void
    {
        $whPdl = Location::factory()->warehouse()->create(['name' => 'Armazém Ponta Delgada']);
        $whAngra = Location::factory()->warehouse()->create(['name' => 'Armazém Angra']);

        $specA = Specification::factory()->create(['name' => 'Dumper D5', 'brand' => 'Ausa']);
        $specB = Specification::factory()->create(['name' => 'Empilhador E2', 'brand' => 'Linde']);

        Equipment::factory()->create(['cat_code' => $specA->cat_code, 'id_location' => $whPdl->id_location]);
        Equipment::factory()->create(['cat_code' => $specB->cat_code, 'id_location' => $whAngra->id_location]);

        $response = $this->get(route('catalog.index', ['location' => $whAngra->id_location]));

        $response->assertStatus(200);
        $response->assertSee('Empilhador E2 Linde');
        $response->assertDontSee('Dumper D5 Ausa');
    }

    public function test_date_filter_excludes_reserved_and_maintenance_units_but_includes_cancelled(): void
    {
        $from = now()->addDays(5)->toDateString();
        $until = now()->addDays(10)->toDateString();

        $specReserved = Specification::factory()->create(['name' => 'Reservada X1', 'brand' => 'CAT']);
        $specMaintenance = Specification::factory()->create(['name' => 'Manutencao M2', 'brand' => 'Volvo']);
        $specCancelled = Specification::factory()->create(['name' => 'Cancelada C3', 'brand' => 'JCB']);

        $unitReserved = Equipment::factory()->create(['cat_code' => $specReserved->cat_code]);
        $unitMaintenance = Equipment::factory()->create(['cat_code' => $specMaintenance->cat_code]);
        $unitCancelled = Equipment::factory()->create(['cat_code' => $specCancelled->cat_code]);

        $reservedRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->addDays(6)->toDateString(),
            'max_return_date' => now()->addDays(12)->toDateString(),
        ]);
        $reservedRental->equipment()->attach($unitReserved->pin);

        StatusRecord::factory()->open()->create([
            'pin' => $unitMaintenance->pin,
            'start_date' => now()->subDay(),
        ]);

        $cancelledRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Cancelled,
            'rental_date' => now()->addDays(5)->toDateString(),
            'max_return_date' => now()->addDays(10)->toDateString(),
        ]);
        $cancelledRental->equipment()->attach($unitCancelled->pin);

        $response = $this->get(route('catalog.index', [
            'from' => $from,
            'until' => $until,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Cancelada C3 JCB');
        $response->assertDontSee('Reservada X1 CAT');
        $response->assertDontSee('Manutencao M2 Volvo');
    }

    public function test_pagination_preserves_query_string(): void
    {
        $category = Category::factory()->create(['name' => 'Plataformas']);
        $spec = Specification::factory()->create(['name' => 'Elevador P10', 'brand' => 'Haulotte']);

        Equipment::factory()->count(15)->create([
            'cat_code' => $spec->cat_code,
            'id_category' => $category->id_category,
        ]);

        $response = $this->get(route('catalog.index', [
            'category' => $category->id_category,
            'q' => 'Haulotte',
            'sort' => 'price_asc',
        ]));

        $response->assertStatus(200);
        $response->assertSee('15 equipamentos');
        $response->assertSee('page=2');
        $response->assertSee('q=Haulotte');
        $response->assertSee('sort=price_asc');
        $response->assertSee('category='.$category->id_category);
    }

    public function test_invalid_dates_return_validation_errors(): void
    {
        $response = $this->from(route('catalog.index'))->get(route('catalog.index', [
            'from' => now()->addDays(10)->toDateString(),
            'until' => now()->addDays(5)->toDateString(),
        ]));

        $response->assertRedirect(route('catalog.index'));
        $response->assertSessionHasErrors('until');
    }

    public function test_sort_by_price_asc_orders_cheapest_first(): void
    {
        $expensiveSpec = Specification::factory()->create(['name' => 'Modelo Caro', 'brand' => 'BrandA', 'time_price' => 450.00]);
        $cheapSpec = Specification::factory()->create(['name' => 'Modelo Barato', 'brand' => 'BrandB', 'time_price' => 45.00]);
        $midSpec = Specification::factory()->create(['name' => 'Modelo Medio', 'brand' => 'BrandC', 'time_price' => 150.00]);

        Equipment::factory()->create(['cat_code' => $expensiveSpec->cat_code]);
        Equipment::factory()->create(['cat_code' => $cheapSpec->cat_code]);
        Equipment::factory()->create(['cat_code' => $midSpec->cat_code]);

        $response = $this->get(route('catalog.index', ['sort' => 'price_asc']));

        $response->assertStatus(200);
        $response->assertSeeInOrder([
            'Modelo Barato BrandB',
            'Modelo Medio BrandC',
            'Modelo Caro BrandA',
        ]);
    }

    public function test_availability_badges_reflect_current_rented_and_maintenance_status(): void
    {
        $rentedUnit = Equipment::factory()->create();
        $maintenanceUnit = Equipment::factory()->create();
        $freeUnit = Equipment::factory()->create();

        $activeRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDay()->toDateString(),
            'max_return_date' => now()->addDays(2)->toDateString(),
        ]);
        $activeRental->equipment()->attach($rentedUnit->pin);

        StatusRecord::factory()->open()->create([
            'pin' => $maintenanceUnit->pin,
            'start_date' => now()->subHour(),
        ]);

        $response = $this->get(route('catalog.index'));

        $response->assertStatus(200);
        $response->assertSee('Alugado');
        $response->assertSee('Em manutenção');
        $response->assertSee('Disponível');
        $response->assertSee((string) $freeUnit->pin);
    }
}
