<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationRecordResource;
use App\Models\Nucleus;
use App\Models\User;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class LocationController extends Controller
{
    public function __construct(
        private readonly LocationService $locationService,
    ) {}

    public function index(Request $request, User $patient): AnonymousResourceCollection
    {
        $nucleus = Nucleus::where('patient_id', $patient->id)->first();

        if ($nucleus === null) {
            abort(404);
        }

        Gate::authorize('view', $nucleus);

        $from = is_string($request->query('from')) && $request->query('from') !== ''
            ? Carbon::parse($request->query('from'))->startOfDay()
            : null;
        $to = is_string($request->query('to')) && $request->query('to') !== ''
            ? Carbon::parse($request->query('to'))->endOfDay()
            : null;

        $records = $this->locationService->historyForPatient($patient, $nucleus, $from, $to);

        return LocationRecordResource::collection($records);
    }
}
