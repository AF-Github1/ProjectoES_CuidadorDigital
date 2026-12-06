<?php

namespace App\Http\Controllers\Biometric;

use App\Http\Controllers\Controller;
use App\Models\Nucleus;
use App\Services\LocationService;
use App\Support\DateRangeResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private readonly LocationService $locationService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        $from = DateRangeResolver::parseDate($request->query('from'))?->startOfDay();
        $to = DateRangeResolver::parseDate($request->query('to'))?->endOfDay();

        $records = collect();
        if ($nucleus !== null) {
            $records = $nucleus->patient !== null
                ? $this->locationService->historyForPatient($nucleus->patient, $nucleus, $from, $to)
                : $this->locationService->historyForNucleus($nucleus, $from, $to);
        }

        return view('locations.index', [
            'nucleus' => $nucleus,
            'records' => $records,
            'from' => $from ? $from->toDateString() : '',
            'to' => $to ? $to->toDateString() : '',
        ]);
    }
}
