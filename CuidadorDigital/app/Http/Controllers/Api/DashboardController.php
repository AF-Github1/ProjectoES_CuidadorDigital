<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Nucleus;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function show(Request $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('view', $nucleus);

        $from = is_string($request->query('from')) && $request->query('from') !== ''
            ? Carbon::parse($request->query('from'))->startOfDay()
            : now()->subDays(6)->startOfDay();
        $to = is_string($request->query('to')) && $request->query('to') !== ''
            ? Carbon::parse($request->query('to'))->endOfDay()
            : now()->endOfDay();

        $data = $this->dashboardService->forNucleus($nucleus, $from, $to);

        return response()->json([
            'nucleus_id' => $nucleus->id,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'kpis' => $data['kpis'],
            'adherence_chart' => $data['adherence_chart'],
            'metric_charts' => $data['metric_charts'],
            'recent_notifications' => NotificationResource::collection($data['recent_notifications']),
            'alert_notifications' => NotificationResource::collection($data['alert_notifications']),
        ]);
    }
}
