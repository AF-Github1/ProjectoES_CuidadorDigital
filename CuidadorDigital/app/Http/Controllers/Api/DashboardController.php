<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Nucleus;
use App\Services\DashboardService;
use App\Services\ScheduleService;
use App\Support\DateRangeResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly ScheduleService $scheduleService,
    ) {}

    public function show(Request $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('view', $nucleus);

        [$from, $to] = DateRangeResolver::resolve($request, 7, $nucleus);

        if ($to->gte(now()->startOfDay())) {
            $this->scheduleService->materializeForDate($nucleus, now());
        }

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
