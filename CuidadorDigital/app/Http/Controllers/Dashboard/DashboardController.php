<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Nucleus;
use App\Services\DashboardService;
use App\Services\ScheduleService;
use App\Support\DateRangeResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly ScheduleService $scheduleService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        [$from, $to, $range, $isCustomRange, $isAllTime] = DateRangeResolver::resolve($request, 7, $nucleus);

        if ($nucleus !== null && $to->gte(now()->startOfDay())) {
            $this->scheduleService->materializeForDate($nucleus, now());
        }

        $data = $nucleus
            ? $this->dashboardService->forNucleus($nucleus, $from, $to)
            : null;

        return view('dashboard.index', [
            'nucleus' => $nucleus,
            'data' => $data,
            'range' => $range,
            'isCustomRange' => $isCustomRange,
            'isAllTime' => $isAllTime,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
