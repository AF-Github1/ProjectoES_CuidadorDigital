<?php

namespace App\Services;

use App\Enums\DoseStatus;
use App\Models\DoseLog;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public static function forgetForNucleus(int $nucleusId): void
    {
        $versionKey = "dashboard:ver:{$nucleusId}";
        $current = (int) Cache::get($versionKey, 1);
        Cache::forever($versionKey, $current + 1);
        Cache::forget("dashboard:nucleus:{$nucleusId}");
    }

    /**
     * @return array<string, mixed>
     */
    public function forNucleus(Nucleus $nucleus, CarbonInterface $from, CarbonInterface $to): array
    {
        $version = (int) Cache::get("dashboard:ver:{$nucleus->id}", 1);
        $cacheKey = "dashboard:nucleus:{$nucleus->id}:v{$version}:{$from->toDateString()}:{$to->toDateString()}";

        return Cache::remember($cacheKey, 60, function () use ($nucleus, $from, $to): array {
            return $this->computeDashboardData($nucleus, $from, $to);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function computeDashboardData(Nucleus $nucleus, CarbonInterface $from, CarbonInterface $to): array
    {
        $rangeStart = $from->copy()->startOfDay();
        $rangeEnd = $to->copy()->endOfDay();

        $doseLogs = DoseLog::query()
            ->where('nucleus_id', $nucleus->id)
            ->whereBetween('scheduled_for', [$rangeStart, $rangeEnd])
            ->orderBy('scheduled_for')
            ->get();

        $totalDoses = $doseLogs->count();
        $confirmedDoses = $doseLogs->where('status', DoseStatus::Confirmed)->count();
        $missedDoses = $doseLogs->where('status', DoseStatus::Missed)->count();
        $adherencePct = $totalDoses > 0 ? (int) round(($confirmedDoses / $totalDoses) * 100) : 0;

        $adherenceChart = $this->buildAdherenceChart($doseLogs, $rangeStart, $rangeEnd);

        $metricConfigs = $nucleus->metricConfigs()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN metric_type LIKE '%Oxig%' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $metricCharts = [];
        $primaryMetricKpi = null;

        foreach ($metricConfigs as $config) {
            $records = MetricRecord::query()
                ->where('nucleus_id', $nucleus->id)
                ->where('metric_config_id', $config->id)
                ->whereBetween('recorded_at', [$rangeStart, $rangeEnd])
                ->orderBy('recorded_at')
                ->get();

            if ($primaryMetricKpi === null) {
                $avg = $records->isNotEmpty() ? round((float) $records->avg('value'), 1) : null;
                $latest = $records->last();
                $primaryMetricKpi = [
                    'name' => $config->metric_type,
                    'unit' => $config->unit,
                    'average' => $avg !== null ? rtrim(rtrim(number_format($avg, 1, '.', ''), '0'), '.') : null,
                    'is_irregular' => $latest?->is_irregular ?? false,
                    'status_label' => $latest === null ? 'Sem registos' : ($latest->is_irregular ? 'Alerta' : 'Normal'),
                ];
            }

            $metricCharts[] = $this->buildMetricChart($config, $records);
        }

        $recentNotifications = $nucleus->notifications()
            ->orderByDesc('occurred_at')
            ->limit(10)
            ->get();

        $alertNotifications = $nucleus->notifications()
            ->alerts()
            ->orderByDesc('occurred_at')
            ->limit(10)
            ->get();

        return [
            'kpis' => [
                'total_doses' => $totalDoses,
                'confirmed_doses' => $confirmedDoses,
                'missed_doses' => $missedDoses,
                'adherence_pct' => $adherencePct,
                'primary_metric' => $primaryMetricKpi,
            ],
            'adherence_chart' => $adherenceChart,
            'metric_charts' => $metricCharts,
            'recent_notifications' => $recentNotifications,
            'alert_notifications' => $alertNotifications,
        ];
    }

    /**
     * @param  Collection<int, DoseLog>  $doseLogs
     * @return array<string, mixed>
     */
    private function buildAdherenceChart($doseLogs, CarbonInterface $from, CarbonInterface $to): array
    {
        $dayShortNames = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
        $grouped = $doseLogs->groupBy(fn (DoseLog $log) => $log->scheduled_for->toDateString());

        $labels = [];
        $values = [];
        $colors = [];
        $fractionLabels = [];

        $cursor = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();

        while ($cursor->lte($end)) {
            $dateKey = $cursor->toDateString();
            $dayLogs = $grouped->get($dateKey, collect());
            $total = $dayLogs->count();
            $confirmed = $dayLogs->where('status', DoseStatus::Confirmed)->count();

            $labels[] = $dayShortNames[$cursor->dayOfWeek].' '.$cursor->format('d/m');
            $values[] = $confirmed;
            $fractionLabels[] = $total > 0 ? "{$confirmed}/{$total}" : '0/0';

            if ($total === 0) {
                $colors[] = '#E2E8F0';
            } elseif ($confirmed === $total) {
                $colors[] = '#0F766E';
            } elseif ($confirmed > 0) {
                $colors[] = '#B45309';
            } else {
                $colors[] = '#B91C1C';
            }

            $cursor = $cursor->addDay();
        }

        return [
            'type' => 'bar',
            'data' => [
                'labels' => $labels,
                'datasets' => [
                    [
                        'label' => 'Tomas confirmadas',
                        'data' => $values,
                        'backgroundColor' => $colors,
                        'borderRadius' => 8,
                        'maxBarThickness' => 36,
                    ],
                ],
            ],
            'options' => [
                'plugins' => [
                    'legend' => ['display' => false],
                    'barValueLabels' => [
                        'labels' => $fractionLabels,
                        'color' => '#0F172A',
                    ],
                ],
                'scales' => [
                    'y' => [
                        'beginAtZero' => true,
                        'ticks' => ['precision' => 0],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  Collection<int, MetricRecord>  $records
     * @return array<string, mixed>
     */
    private function buildMetricChart(MetricConfig $config, $records): array
    {
        $labels = $records->map(fn (MetricRecord $r) => $r->recorded_at->format('d/m H:i'))->values()->all();
        $values = $records->map(fn (MetricRecord $r) => (float) $r->value)->values()->all();
        $minFormatted = rtrim(rtrim(number_format($config->min_limit, 2, '.', ''), '0'), '.');

        return [
            'title' => $config->metric_type,
            'unit' => $config->unit,
            'config' => [
                'type' => 'line',
                'data' => [
                    'labels' => $labels,
                    'datasets' => [
                        [
                            'label' => "{$config->metric_type} ({$config->unit})",
                            'data' => $values,
                            'borderColor' => '#0F766E',
                            'backgroundColor' => 'rgba(15, 118, 110, 0.12)',
                            'pointBackgroundColor' => '#0F766E',
                            'pointRadius' => 4,
                            'tension' => 0.2,
                            'fill' => false,
                        ],
                    ],
                ],
                'options' => [
                    'plugins' => [
                        'legend' => ['display' => false],
                        'thresholdLine' => [
                            'value' => (float) $config->min_limit,
                            'label' => "Limite {$minFormatted}{$config->unit}",
                            'color' => '#B91C1C',
                        ],
                    ],
                ],
            ],
        ];
    }
}
