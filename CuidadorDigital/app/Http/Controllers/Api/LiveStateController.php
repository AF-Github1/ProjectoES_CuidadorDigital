<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LiveStateController as WebLiveStateController;
use App\Models\Nucleus;
use App\Services\NucleusHomeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LiveStateController extends Controller
{
    public function __construct(
        private readonly NucleusHomeService $homeService,
        private readonly WebLiveStateController $webLiveStateController,
    ) {}

    public function todaySnapshot(Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('view', $nucleus);

        return response()->json($this->homeService->buildTodaySnapshot($nucleus));
    }

    public function liveState(Request $request, Nucleus $nucleus): JsonResponse
    {
        return $this->webLiveStateController->show($request, $nucleus);
    }
}
