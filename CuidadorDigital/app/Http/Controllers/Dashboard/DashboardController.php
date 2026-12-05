<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Nucleus;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        [$from, $to, $range] = $this->resolveDateRange($request);

        $data = $nucleus
            ? $this->dashboardService->forNucleus($nucleus, $from, $to)
            : null;

        return view('dashboard.index', [
            'nucleus' => $nucleus,
            'data' => $data,
            'range' => $range,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: int}
     */
    private function resolveDateRange(Request $request): array
    {
        $fromParam = $request->query('from');
        $toParam = $request->query('to');

        if (is_string($fromParam) && $fromParam !== '' && is_string($toParam) && $toParam !== '') {
            $from = Carbon::parse($fromParam)->startOfDay();
            $to = Carbon::parse($toParam)->endOfDay();

            if ($from->lte($to)) {
                return [$from, $to, max(1, (int) $from->diffInDays($to) + 1)];
            }
        }

        $range = in_array((int) $request->query('range', 7), [7, 14, 30], true)
            ? (int) $request->query('range', 7)
            : 7;

        $to = now()->endOfDay();
        $from = now()->subDays($range - 1)->startOfDay();

        return [$from, $to, $range];
    }
}
