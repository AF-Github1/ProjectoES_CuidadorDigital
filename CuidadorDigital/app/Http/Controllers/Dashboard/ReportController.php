<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Nucleus;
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

        [$from, $to] = DateRangeResolver::resolve($request);

        return $this->reportExportService->exportCsv($nucleus, $from, $to);
    }

    public function visual(Request $request): View|RedirectResponse
    {
        $nucleus = $this->currentNucleus($request);
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para consultar relatórios.');
        }

        [$from, $to] = DateRangeResolver::resolve($request);

        return view('dashboard.report', $this->reportExportService->buildVisualReportData($nucleus, $from, $to));
    }

    private function currentNucleus(Request $request): ?Nucleus
    {
        /** @var Nucleus|null $nucleus */
        return $request->attributes->get('current_nucleus');
    }
}
