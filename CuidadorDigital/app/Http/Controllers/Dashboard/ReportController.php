<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\ReportExportService;
use App\Support\DateRangeResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportExportService $reportExportService,
    ) {}

    public function csv(Request $request): StreamedResponse|RedirectResponse
    {
        $nucleus = $this->currentNucleus($request);
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para exportar relatórios.');
        }

        [$from, $to] = DateRangeResolver::resolve($request, 7, $nucleus);

        return $this->reportExportService->exportCsv($nucleus, $from, $to);
    }

    public function visual(Request $request): View|RedirectResponse
    {
        $nucleus = $this->currentNucleus($request);
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para consultar relatórios.');
        }

        [$from, $to, , , $isAllTime] = DateRangeResolver::resolve($request, 7, $nucleus);

        return view('dashboard.report', [
            ...$this->reportExportService->buildVisualReportData($nucleus, $from, $to),
            'isAllTime' => $isAllTime,
        ]);
    }
}
