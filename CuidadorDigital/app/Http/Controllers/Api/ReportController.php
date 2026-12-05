<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DoseLogResource;
use App\Http\Resources\MedicationResource;
use App\Http\Resources\MetricRecordResource;
use App\Models\Nucleus;
use App\Services\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportExportService $reportExportService,
    ) {}

    public function export(Request $request, Nucleus $nucleus): JsonResponse|StreamedResponse
    {
        Gate::authorize('view', $nucleus);

        $from = is_string($request->query('from')) && $request->query('from') !== ''
            ? Carbon::parse($request->query('from'))->startOfDay()
            : now()->subDays(6)->startOfDay();
        $to = is_string($request->query('to')) && $request->query('to') !== ''
            ? Carbon::parse($request->query('to'))->endOfDay()
            : now()->endOfDay();

        if ($request->query('format') === 'csv') {
            return $this->reportExportService->exportCsv($nucleus, $from, $to);
        }

        $data = $this->reportExportService->buildVisualReportData($nucleus, $from, $to);

        return response()->json([
            'nucleus_id' => $nucleus->id,
            'nucleus_name' => $nucleus->name,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'kpis' => $data['kpis'],
            'medications' => MedicationResource::collection($data['medications']),
            'dose_logs' => DoseLogResource::collection($data['dose_logs']),
            'metric_records' => MetricRecordResource::collection($data['metric_records']),
        ]);
    }
}
