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
        Cache::add($versionKey, 1);
        Cache::increment($versionKey);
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

        $now = now();
        $confirmedDoses = $doseLogs->where('status', DoseStatus::Confirmed)->count();
        $missedDoses = $doseLogs->where('status', DoseStatus::Missed)->count();
        #Exclude future scheduled pending doses from adherence denominator so morning views aren't penalized.
        $dueOrResolvedDoses = $doseLogs->filter(
            fn (DoseLog $log): bool => $log->status !== DoseStatus::Pending || $log->scheduled_for->lte($now)
        );
        $totalDoses = $dueOrResolvedDoses->count();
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
        $totalDays = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $groupByMonth = $totalDays > 90;

        $labels = [];
        $values = [];
        $colors = [];
        $fractionLabels = [];

        if ($groupByMonth) {
            $grouped = $doseLogs->groupBy(fn (DoseLog $log) => $log->scheduled_for->format('Y-m'));
            $cursor = $from->copy()->startOfMonth();
            $end = $to->copy()->startOfMonth();

            while ($cursor->lte($end)) {
                $monthKey = $cursor->format('Y-m');
                $bucketLogs = $grouped->get($monthKey, collect());
                $total = $bucketLogs->count();
                $confirmed = $bucketLogs->where('status', DoseStatus::Confirmed)->count();
                $missed = $bucketLogs->where('status', DoseStatus::Missed)->count();

                $labels[] = $cursor->format('m/Y');
                $values[] = $confirmed;
                $fractionLabels[] = $total > 0 ? "{$confirmed}/{$total}" : '0/0';
                $colors[] = $this->resolveAdherenceBarColor($total, $confirmed, $missed);

                $cursor = $cursor->addMonthNoOverflow();
            }
        } else {
            $grouped = $doseLogs->groupBy(fn (DoseLog $log) => $log->scheduled_for->toDateString());
            $cursor = $from->copy()->startOfDay();
            $end = $to->copy()->startOfDay();

            while ($cursor->lte($end)) {
                $dateKey = $cursor->toDateString();
                $dayLogs = $grouped->get($dateKey, collect());
                $total = $dayLogs->count();
                $confirmed = $dayLogs->where('status', DoseStatus::Confirmed)->count();
                $missed = $dayLogs->where('status', DoseStatus::Missed)->count();

                $labels[] = $dayShortNames[$cursor->dayOfWeek].' '.$cursor->format('d/m');
                $values[] = $confirmed;
                $fractionLabels[] = $total > 0 ? "{$confirmed}/{$total}" : '0/0';
                $colors[] = $this->resolveAdherenceBarColor($total, $confirmed, $missed);

                $cursor = $cursor->addDay();
            }
        }

        $showBarLabels = count($labels) <= 14;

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
                'layout' => [
                    'padding' => ['top' => $showBarLabels ? 22 : 8],
                ],
                'plugins' => [
                    'legend' => ['display' => false],
                    'barValueLabels' => [
                        'labels' => $showBarLabels ? $fractionLabels : [],
                        'color' => '#0F172A',
                    ],
                ],
                'scales' => [
                    'y' => [
                        'beginAtZero' => true,
                        'grace' => '15%',
                        'ticks' => ['precision' => 0],
                    ],
                ],
            ],
        ];
    }

    private function resolveAdherenceBarColor(int $total, int $confirmed, int $missed): string
    {
        if ($total === 0) {
            return '#E2E8F0';
        }

        if ($confirmed === $total) {
            return '#0F766E';
        }

        if ($confirmed > 0) {
            return '#B45309';
        }

        if ($missed > 0) {
            return '#B91C1C';
        }

        return '#94A3B8';
    }

    /**
     * @param  Collection<int, MetricRecord>  $records
     * @return array<string, mixed>
     */
    private function buildMetricChart(MetricConfig $config, $records): array
    {
        $labels = $records->map(fn (MetricRecord $r) => $r->recorded_at->format('d/m H:i'))->values()->all();
        $values = $records->map(fn (MetricRecord $r) => (float) $r->value)->values()->all();
        $minLimit = (float) $config->min_limit;
        $maxLimit = (float) $config->max_limit;
        $minFormatted = rtrim(rtrim(number_format($minLimit, 2, '.', ''), '0'), '.');
        $maxFormatted = rtrim(rtrim(number_format($maxLimit, 2, '.', ''), '0'), '.');

        $allPoints = array_merge($values, [$minLimit, $maxLimit]);
        $dataMin = min($allPoints);
        $dataMax = max($allPoints);
        $padding = max(1.0, round(($dataMax - $dataMin) * 0.12, 2));

        $thresholdLines = [
            [
                'value' => $minLimit,
                'label' => "Mín. {$minFormatted}{$config->unit}",
                'color' => '#B91C1C',
            ],
            [
                'value' => $maxLimit,
                'label' => "Máx. {$maxFormatted}{$config->unit}",
                'color' => '#B45309',
            ],
        ];

        return [
            'title' => $config->metric_type,
            'unit' => $config->unit,
            'has_records' => $records->isNotEmpty(),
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
                            'value' => $minLimit,
                            'label' => "Limite {$minFormatted}{$config->unit}",
                            'color' => '#B91C1C',
                        ],
                        'thresholdLines' => $thresholdLines,
                    ],
                    'scales' => [
                        'y' => [
                            'suggestedMin' => $dataMin - $padding,
                            'suggestedMax' => $dataMax + $padding,
                        ],
                    ],
                ],
            ],
        ];
    }
}
