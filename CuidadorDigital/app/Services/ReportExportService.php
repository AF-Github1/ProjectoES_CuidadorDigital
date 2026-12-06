<?php

namespace App\Services;

use App\Models\DoseLog;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use Carbon\CarbonInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function exportCsv(Nucleus $nucleus, CarbonInterface $from, CarbonInterface $to): StreamedResponse
    {
        $data = $this->buildVisualReportData($nucleus, $from, $to);
        $filename = sprintf(
            'cuidador-digital-relatorio-%d-%s-%s.csv',
            $nucleus->id,
            $from->toDateString(),
            $to->toDateString(),
        );

        return response()->streamDownload(function () use ($data, $nucleus, $from, $to): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Portuguese accent handling in Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Relatório Cuidador Digital']);
            fputcsv($handle, ['Núcleo', $this->sanitizeCsvCell($nucleus->name)]);
            fputcsv($handle, ['Período', $from->format('d/m/Y').' a '.$to->format('d/m/Y')]);
            fputcsv($handle, ['Adesão (%)', $data['kpis']['adherence_pct'].'%']);
            fputcsv($handle, ['Tomas confirmadas', $data['kpis']['confirmed_doses']]);
            fputcsv($handle, ['Tomas perdidas', $data['kpis']['missed_doses']]);
            fputcsv($handle, []);

            fputcsv($handle, ['Registo de Tomas']);
            fputcsv($handle, ['Data/Hora Agendada', 'Medicamento', 'Estado', 'Dose Consumida', 'Confirmado Em']);
            foreach ($data['dose_logs'] as $log) {
                fputcsv($handle, [
                    $log->scheduled_for->format('d/m/Y H:i'),
                    $this->sanitizeCsvCell($log->medication?->name ?? ''),
                    $log->status->label(),
                    $log->consumed_dose ?? '',
                    $log->consumed_at?->format('d/m/Y H:i') ?? '',
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Inventário Atual']);
            fputcsv($handle, ['Medicamento', 'Stock Atual', 'Stock Mínimo', 'Unidade', 'Estado', 'Validade']);
            foreach ($data['medications'] as $med) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($med->name),
                    $med->total_quantity,
                    $med->min_quantity,
                    $this->sanitizeCsvCell($med->unit_type),
                    $med->status->label(),
                    $med->expiry_date?->format('d/m/Y') ?? '',
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Leituras Biométricas']);
            fputcsv($handle, ['Data/Hora', 'Métrica', 'Valor', 'Unidade', 'Irregular']);
            foreach ($data['metric_records'] as $record) {
                fputcsv($handle, [
                    $record->recorded_at->format('d/m/Y H:i'),
                    $this->sanitizeCsvCell($record->metricConfig?->metric_type ?? ''),
                    $record->value,
                    $this->sanitizeCsvCell($record->unit),
                    $record->is_irregular ? 'Sim' : 'Não',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildVisualReportData(Nucleus $nucleus, CarbonInterface $from, CarbonInterface $to): array
    {
        $dashboard = $this->dashboardService->forNucleus($nucleus, $from, $to);
        $rangeStart = $from->copy()->startOfDay();
        $rangeEnd = $to->copy()->endOfDay();

        return [
            'nucleus' => $nucleus->loadMissing('patient'),
            'from' => $from,
            'to' => $to,
            'kpis' => $dashboard['kpis'],
            'medications' => $nucleus->medications()->orderBy('name')->get(),
            'dose_logs' => DoseLog::query()
                ->with(['medication', 'confirmedBy'])
                ->where('nucleus_id', $nucleus->id)
                ->whereBetween('scheduled_for', [$rangeStart, $rangeEnd])
                ->orderByDesc('scheduled_for')
                ->get(),
            'metric_records' => MetricRecord::query()
                ->with('metricConfig')
                ->where('nucleus_id', $nucleus->id)
                ->whereBetween('recorded_at', [$rangeStart, $rangeEnd])
                ->orderByDesc('recorded_at')
                ->get(),
        ];
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
