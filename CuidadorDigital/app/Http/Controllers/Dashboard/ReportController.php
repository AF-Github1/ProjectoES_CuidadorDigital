<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Nucleus;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportExportService $reportExportService,
    ) {}

    public function csv(Request $request): StreamedResponse
    {
        $nucleus = $this->requireNucleus($request);
        [$from, $to] = $this->resolveRange($request);

        return $this->reportExportService->exportCsv($nucleus, $from, $to);
    }

    public function visual(Request $request): View
    {
        $nucleus = $this->requireNucleus($request);
        [$from, $to] = $this->resolveRange($request);

        return view('dashboard.report', $this->reportExportService->buildVisualReportData($nucleus, $from, $to));
    }

    private function requireNucleus(Request $request): Nucleus
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');

        if ($nucleus === null) {
            abort(403, 'Não existe nenhum núcleo ativo selecionado.');
        }

        return $nucleus;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        $fromParam = $request->query('from');
        $toParam = $request->query('to');

        if (is_string($fromParam) && $fromParam !== '' && is_string($toParam) && $toParam !== '') {
            return [Carbon::parse($fromParam)->startOfDay(), Carbon::parse($toParam)->endOfDay()];
        }

        $range = in_array((int) $request->query('range', 7), [7, 14, 30], true)
            ? (int) $request->query('range', 7)
            : 7;

        return [now()->subDays($range - 1)->startOfDay(), now()->endOfDay()];
    }
}
