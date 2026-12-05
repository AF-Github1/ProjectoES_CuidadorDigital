<?php

namespace App\Http\Controllers\Biometric;

use App\Http\Controllers\Controller;
use App\Models\Nucleus;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
        $from = is_string($request->query('from')) && $request->query('from') !== ''
            ? Carbon::parse($request->query('from'))->startOfDay()
            : null;
        $to = is_string($request->query('to')) && $request->query('to') !== ''
            ? Carbon::parse($request->query('to'))->endOfDay()
            : null;

        $records = collect();
        if ($nucleus !== null && $nucleus->patient !== null) {
            $records = $this->locationService->historyForPatient(
                $nucleus->patient,
                $nucleus,
                $from,
                $to,
            );
        }

        return view('locations.index', [
            'nucleus' => $nucleus,
            'records' => $records,
            'from' => $request->query('from', ''),
            'to' => $request->query('to', ''),
        ]);
    }
}
