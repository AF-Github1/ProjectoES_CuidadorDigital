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

        // Seed 2–3 physical units for every explicit non-vehicle construction equipment specification,
        // matched cleanly to its own non-vehicle category.
        foreach (SpecificationSeeder::NON_VEHICLE_SPECS as $specDef) {
            $category = $categories->get($specDef['category']) ?? $categories->first();

            for ($u = 0; $u < 3; $u++) {
                $warehouse = $warehouses[$warehouseIndex % $warehouses->count()];
                $warehouseIndex++;

                Equipment::factory()->create([
                    'cat_code' => $specDef['cat_code'],
                    'id_category' => $category->id_category,
                    'id_location' => $warehouse->id_location,
                ]);
            }
        }

        // Seed heavy machinery / vehicle units across the remaining categories and specifications.
        $vehicleSpecs = $specifications->whereNotIn('cat_code', $nonVehicleCodes)->values();
        $vehicleCategories = $categories
            ->except(['Baterias e Energia', 'Betoneiras e Ferramentas', 'Andaimes e Estruturas'])
            ->values();

        if ($vehicleSpecs->isEmpty() || $vehicleCategories->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 60; $i++) {
            $spec = $vehicleSpecs[$i % $vehicleSpecs->count()];
            $category = $vehicleCategories[$i % $vehicleCategories->count()];
            $warehouse = $warehouses[$warehouseIndex % $warehouses->count()];
            $warehouseIndex++;

            Equipment::factory()->create([
                'cat_code' => $spec->cat_code,
                'id_category' => $category->id_category,
                'id_location' => $warehouse->id_location,
            ]);
        }
    }
}
