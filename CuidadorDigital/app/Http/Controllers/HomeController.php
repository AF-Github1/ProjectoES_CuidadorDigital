<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Services\AvailabilityService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(AvailabilityService $availability): View
    {
        $categories = Category::withCount('equipment')
            ->orderBy('name')
            ->get();

        $featuredEquipment = Equipment::with(['specification', 'category', 'location'])
            ->orderBy('pin')
            ->take(8)
            ->get();

        $equipmentStatuses = [];
        foreach ($featuredEquipment as $unit) {
            $equipmentStatuses[$unit->pin] = $availability->currentStatus($unit);
        }

        $warehouses = Location::warehouses()
            ->orderBy('name')
            ->get();

        return view('home', [
            'categories' => $categories,
            'featuredEquipment' => $featuredEquipment,
            'equipmentStatuses' => $equipmentStatuses,
            'warehouses' => $warehouses,
        ]);
    }
}
