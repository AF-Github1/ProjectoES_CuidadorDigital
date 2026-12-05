<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Specification;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $specifications = Specification::all();
        $categories = Category::all()->keyBy('name');
        $warehouses = Location::warehouses()->get();

        if ($specifications->isEmpty() || $categories->isEmpty() || $warehouses->isEmpty()) {
            return;
        }

        $nonVehicleCodes = collect(SpecificationSeeder::NON_VEHICLE_SPECS)->pluck('cat_code')->all();
        $warehouseIndex = 0;
        $today = now()->startOfDay();

        // 1. Seed 3 active physical units for every explicit non-vehicle equipment specification (30 units)
        foreach (SpecificationSeeder::NON_VEHICLE_SPECS as $specDef) {
            $category = $categories->get($specDef['category']) ?? $categories->first();

            for ($u = 0; $u < 3; $u++) {
                $warehouse = $warehouses[$warehouseIndex % $warehouses->count()];
                $warehouseIndex++;

                Equipment::factory()->create([
                    'cat_code' => $specDef['cat_code'],
                    'id_category' => $category->id_category,
                    'id_location' => $warehouse->id_location,
                    'acquired_date' => $today->copy()->subMonths(random_int(14, 70))->toDateString(),
                ]);
            }
        }

        // 2. Seed 65 active heavy machinery / vehicle units across the remaining categories (total active = 95)
        $vehicleSpecs = $specifications->whereNotIn('cat_code', $nonVehicleCodes)->values();
        $vehicleCategories = $categories
            ->except(['Baterias e Energia', 'Betoneiras e Ferramentas', 'Andaimes e Estruturas'])
            ->values();

        if ($vehicleSpecs->isEmpty() || $vehicleCategories->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 65; $i++) {
            $spec = $vehicleSpecs[$i % $vehicleSpecs->count()];
            $category = $vehicleCategories[$i % $vehicleCategories->count()];
            $warehouse = $warehouses[$warehouseIndex % $warehouses->count()];
            $warehouseIndex++;

            Equipment::factory()->create([
                'cat_code' => $spec->cat_code,
                'id_category' => $category->id_category,
                'id_location' => $warehouse->id_location,
                'acquired_date' => $today->copy()->subMonths(random_int(12, 72))->toDateString(),
            ]);
        }

        // 3. Seed 14 historically discarded (soft-deleted) units (~13% fleet churn over 5 years)
        //    Several were retired within the last 1–10 months so the 12-month admin graphs show
        //    clear historical discarded-equipment usage & revenue alongside older retired units.
        $discardAgesInMonths = [1, 2, 3, 4, 6, 8, 9, 11, 15, 20, 26, 32, 39, 46];
        $allCategories = $categories->values();

        foreach ($discardAgesInMonths as $idx => $monthsAgoDiscarded) {
            $isNonVehicle = $idx % 4 === 0;
            if ($isNonVehicle) {
                $specDef = SpecificationSeeder::NON_VEHICLE_SPECS[$idx % count(SpecificationSeeder::NON_VEHICLE_SPECS)];
                $catCode = $specDef['cat_code'];
                $category = $categories->get($specDef['category']) ?? $allCategories->first();
            } else {
                $spec = $vehicleSpecs[$idx % $vehicleSpecs->count()];
                $catCode = $spec->cat_code;
                $category = $vehicleCategories[$idx % $vehicleCategories->count()];
            }

            $warehouse = $warehouses[$warehouseIndex % $warehouses->count()];
            $warehouseIndex++;

            $deletedAt = $today->copy()->subMonths($monthsAgoDiscarded)->subDays(random_int(1, 18));
            $acquiredDate = $deletedAt->copy()->subMonths(random_int(24, 48));

            $unit = Equipment::factory()->create([
                'cat_code' => $catCode,
                'id_category' => $category->id_category,
                'id_location' => $warehouse->id_location,
                'acquired_date' => $acquiredDate->toDateString(),
                'description' => 'Unidade abatida da frota após fim de vida útil / desgaste acumulado.',
            ]);

            $unit->deleted_at = $deletedAt;
            $unit->saveQuietly();
        }
    }
}
