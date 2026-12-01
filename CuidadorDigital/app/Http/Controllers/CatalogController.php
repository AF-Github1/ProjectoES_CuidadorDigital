<?php

namespace App\Http\Controllers;

use App\Builders\EquipmentSearchBuilder;
use App\Http\Requests\CatalogFilterRequest;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Services\AvailabilityService;
use App\Services\PricingCalculator;
use Carbon\Carbon;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        private AvailabilityService $availability,
        private PricingCalculator $pricing,
    ) {}

    public function index(CatalogFilterRequest $request): View
    {
        return $this->renderCatalog($request);
    }

    public function category(Category $category, CatalogFilterRequest $request): View
    {
        return $this->renderCatalog($request, $category);
    }

    public function show(Equipment $equipment, CatalogFilterRequest $request): View
    {
        $equipment->load(['specification', 'category', 'location']);

        $validated = $request->validated();
        $from = $validated['from'] ?? null;
        $until = $validated['until'] ?? null;

        $isAdmin = auth('admin')->check();
        $isClient = auth('client')->check();

        if (! $isAdmin && ! $isClient) {
            $intendedParams = ['equipment' => $equipment];
            if ($from !== null && $until !== null) {
                $intendedParams['from'] = $from;
                $intendedParams['until'] = $until;
            }
            $request->session()->put('url.intended', route('catalog.show', $intendedParams));
        }

        $dailyPrice = (float) ($equipment->specification?->time_price ?? 0.0);
        $weeklyPrice = $this->pricing->weeklyPrice($dailyPrice);
        $monthlyPrice = $this->pricing->monthlyPrice($dailyPrice);

        $currentStatus = $this->availability->currentStatus($equipment);
        $upcomingUnavailable = $this->availability->upcomingUnavailablePeriods($equipment);

        $checkedAvailability = null;
        $quote = null;

        if ($from !== null && $until !== null) {
            $fromDate = Carbon::parse($from);
            $untilDate = Carbon::parse($until);
            $checkedAvailability = $this->availability->isAvailable($equipment, $fromDate, $untilDate);

            if ($checkedAvailability) {
                $quote = $this->pricing->quote([$equipment], $fromDate, $untilDate);
            }
        }

        $rentalHistory = null;
        $statusHistory = null;

        if ($isAdmin) {
            $rentalHistory = $equipment->rentals()
                ->with('client')
                ->orderByDesc('rental_date')
                ->orderByDesc('id_record')
                ->get();

            $statusHistory = $equipment->statusRecords()
                ->orderByDesc('start_date')
                ->orderByDesc('id_status_record')
                ->get();
        }

        return view('catalog.show', [
            'equipment' => $equipment,
            'dailyPrice' => $dailyPrice,
            'weeklyPrice' => $weeklyPrice,
            'monthlyPrice' => $monthlyPrice,
            'currentStatus' => $currentStatus,
            'upcomingUnavailable' => $upcomingUnavailable,
            'from' => $from,
            'until' => $until,
            'checkedAvailability' => $checkedAvailability,
            'quote' => $quote,
            'rentalHistory' => $rentalHistory,
            'statusHistory' => $statusHistory,
        ]);
    }

    private function renderCatalog(CatalogFilterRequest $request, ?Category $selectedCategory = null): View
    {
        $validated = $request->validated();

        $q = $validated['q'] ?? null;
        $categoryId = $selectedCategory?->id_category
            ?? (isset($validated['category']) ? (int) $validated['category'] : null);
        $locationId = isset($validated['location']) ? (int) $validated['location'] : null;
        $from = $validated['from'] ?? null;
        $until = $validated['until'] ?? null;
        $sort = $validated['sort'] ?? null;

        $equipment = EquipmentSearchBuilder::new($this->availability)
            ->search($q)
            ->inCategory($categoryId)
            ->atLocation($locationId)
            ->availableBetween($from, $until)
            ->sortBy($sort)
            ->paginate(12)
            ->withQueryString();

        $fromDate = $from !== null ? Carbon::parse($from) : null;
        $untilDate = $until !== null ? Carbon::parse($until) : null;

        $equipmentStatuses = [];
        foreach ($equipment as $unit) {
            if ($fromDate !== null && $untilDate !== null) {
                $equipmentStatuses[$unit->pin] = $this->availability->isAvailable($unit, $fromDate, $untilDate)
                    ? 'available'
                    : 'unavailable';
            } else {
                $equipmentStatuses[$unit->pin] = $this->availability->currentStatus($unit);
            }
        }

        $categories = Category::withCount('equipment')
            ->orderBy('name')
            ->get();

        $warehouses = Location::warehouses()
            ->orderBy('name')
            ->get();

        $activeCategory = $selectedCategory
            ?? ($categoryId !== null ? $categories->firstWhere('id_category', $categoryId) : null);

        return view('catalog.index', [
            'equipment' => $equipment,
            'equipmentStatuses' => $equipmentStatuses,
            'categories' => $categories,
            'totalEquipmentCount' => Equipment::count(),
            'warehouses' => $warehouses,
            'activeCategory' => $activeCategory,
            'filters' => [
                'q' => $q,
                'category' => $categoryId,
                'location' => $locationId,
                'from' => $from,
                'until' => $until,
                'sort' => $sort,
            ],
        ]);
    }
}
